<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\OrderRequest;
use App\Http\Requests\Api\PromoCodeRequest;
use App\Models\Course;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\UserChapter;
use App\Models\UserCourse;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Charge;
use Stripe\Stripe;

class OrderController extends BaseController
{
    public function myOrders()
    {
        $orders = Order::where('user_id', auth()->id())->with(['orderDetail.course'])->get();
        return $this->respond($orders, [], true, __('Orders retrieved successfully'));
    }

    // public function store(OrderRequest $request)
    // {
    //     try {
    //         $validated = $request->validated();
    //         $subtotal = collect($validated['courses'])->sum(function ($courseData) {
    //             $course = Course::findOrFail($courseData['course_id']);
    //             return $course->price * $courseData['quantity'];
    //         });

    //         $promo = $request->filled('promo_code') ? PromoCode::active()->code($validated['promo_code'])->first() : null;
    //         $promoDiscount = $promo ? $promo->calculateDiscount($subtotal) : 0;

    //         if ($promo && $promo->max_amount && $subtotal < $promo->max_amount) {
    //             return $this->respondInternalError(__('Cart total must be greater than ' . $promo->max_amount));
    //         }
    //         $total = $subtotal - $promoDiscount;
    //         $stripeSecret = config('services.stripe.secret');
    //         if (empty($stripeSecret)) {
    //             return $this->respondInternalError(__('Stripe is not configured. Set STRIPE_SECRET in your .env file.'));
    //         }

    //         $isOrderExist = Order::whereUserId($request->user_id)
    //             ->whereHas('orderDetail', function ($query) use ($request) {
    //                 $query->whereIn('course_id', collect($request->courses)->pluck('course_id'));
    //             })->exists();

    //         if ($isOrderExist) {
    //             return $this->respondInternalError(__('You have already purchased this course.'));
    //         }

    //         DB::beginTransaction();
    //         Stripe::setApiKey($stripeSecret);
    //         $charge = Charge::create([
    //             'amount' => $total * 100,
    //             'currency' => 'usd',
    //             'description' => __('Course Order Payment'),
    //             'source' => $request->stripe_token,
    //         ]);

    //         $order = Order::create([
    //             'user_id' => $request->user_id,
    //             'first_name' => $request->first_name,
    //             'last_name' => $request->last_name,
    //             'phone' => $request->phone,
    //             'email' => $request->email,
    //             'address_line_1' => $request->address_line_1,
    //             'address_line_2' => $request->address_line_2,
    //             'city' => $request->city,
    //             'state' => $request->state,
    //             'country' => $request->country,
    //             'postcode' => $request->postcode,
    //             'additional_information' => $request->additional_information,
    //             'subtotal' => $subtotal,
    //             'promo_discount' => $promoDiscount,
    //             'total' => $total,
    //             'promo_code_id' => $promo ? $promo->id : null,
    //             'stripe_payment_id' => $charge->id,
    //             'status' => 'completed',
    //         ]);

    //         collect($validated['courses'])->each(function ($courseData) use ($order) {
    //             $course = Course::findOrFail($courseData['course_id']);
    //             OrderDetail::create([
    //                 'order_id' => $order->id,
    //                 'course_id' => $course->id,
    //                 'quantity' => $courseData['quantity'],
    //                 'price' => $course->price,
    //                 'total' => $course->price * $courseData['quantity'],
    //             ]);

    //             UserCourse::firstOrCreate(
    //                 ['user_id' => $order->user_id, 'course_id' => $course->id],
    //                 ['progress' => 0, 'completed' => false]
    //             );
    //         });

    //         DB::commit();

    //         return $this->respond($order, [], true, __('Order placed successfully'));

    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         Log::error($e->getMessage());
    //         return $this->respondInternalError(__('An error occurred while placing the order.'));
    //     }
    // }


    public function store(OrderRequest $request)
    {
        try {
            $validated = $request->validated();

            // Demo payment is allowed only in local development.
            $isDemoPayment = app()->environment('local');

            if (!$isDemoPayment && empty($request->stripe_token)) {
                return $this->respondBadRequest(
                    [],
                    false,
                    __('Payment token is required.')
                );
            }

            // Calculate subtotal using database course prices.
            $courses = collect($validated['courses']);

            $subtotal = $courses->sum(function ($courseData) {
                $course = Course::findOrFail($courseData['course_id']);

                return $course->price * $courseData['quantity'];
            });

            // Validate promo code.
            $promo = $request->filled('promo_code')
                ? PromoCode::active()
                ->code($validated['promo_code'])
                ->first()
                : null;

            $promoDiscount = $promo
                ? $promo->calculateDiscount($subtotal)
                : 0;

            if (
                $promo &&
                $promo->max_amount &&
                $subtotal < $promo->max_amount
            ) {
                return $this->respondInternalError(
                    __('Cart total must be greater than ' . $promo->max_amount)
                );
            }

            $total = $subtotal - $promoDiscount;

            // Get the authenticated user.
            $userId = auth()->id();

            if (!$userId) {
                return $this->respondUnauthorized(
                    [],
                    false,
                    __('Please login to purchase a course.')
                );
            }

            // Prevent purchasing an already purchased course.
            $isOrderExist = Order::where('user_id', $userId)
                ->whereHas('orderDetail', function ($query) use ($courses) {
                    $query->whereIn(
                        'course_id',
                        $courses->pluck('course_id')
                    );
                })
                ->exists();

            if ($isOrderExist) {
                return $this->respondInternalError(
                    __('You have already purchased this course.')
                );
            }

            DB::beginTransaction();

            $charge = null;

            // Real Stripe payment outside local development.
            if (!$isDemoPayment) {
                $stripeSecret = config('services.stripe.secret');

                if (empty($stripeSecret)) {
                    DB::rollBack();

                    return $this->respondInternalError(
                        __('Stripe is not configured.')
                    );
                }

                Stripe::setApiKey($stripeSecret);

                $charge = Charge::create([
                    'amount' => (int) round($total * 100),
                    'currency' => 'usd',
                    'description' => __('Course Order Payment'),
                    'source' => $request->stripe_token,
                ]);
            }

            // Create order.
            $order = Order::create([
                'user_id' => $userId,
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address_line_1' => $request->address_line_1,
                'address_line_2' => $request->address_line_2,
                'city' => $request->city,
                'state' => $request->state,
                'country' => $request->country,
                'postcode' => $request->postcode,
                'additional_information' => $request->additional_information,
                'subtotal' => $subtotal,
                'promo_discount' => $promoDiscount,
                'total' => $total,
                'promo_code_id' => $promo ? $promo->id : null,
                'stripe_payment_id' => $charge ? $charge->id : null,
                'status' => 'completed',
            ]);

            // Create order details and enroll the user.
            foreach ($courses as $courseData) {
                $course = Course::findOrFail($courseData['course_id']);

                OrderDetail::create([
                    'order_id' => $order->id,
                    'course_id' => $course->id,
                    'quantity' => $courseData['quantity'],
                    'price' => $course->price,
                    'total' => $course->price * $courseData['quantity'],
                ]);

                UserCourse::firstOrCreate(
                    [
                        'user_id' => $userId,
                        'course_id' => $course->id,
                    ],
                    [
                        'progress' => 0,
                        'completed' => false,
                    ]
                );
            }

            DB::commit();

            return $this->respond(
                $order->load('orderDetail.course'),
                [],
                true,
                $isDemoPayment
                    ? __('Demo order placed successfully. No payment was charged.')
                    : __('Order placed successfully')
            );
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Order creation failed: ' . $e->getMessage());

            return $this->respondInternalError(
                __('An error occurred while placing the order.')
            );
        }
    }


    public function checkPromoCode(PromoCodeRequest $request)
    {
        $promo = PromoCode::where('code', $request->code)
            ->where('is_active', 1) // Check if the promo code is active
            ->first();

        if (!$promo) {
            return $this->respondInternalError(__('Promo code not found or inactive.'));
        }

        // Check if the promo code is within the valid date range
        $currentDate = now();
        if ($promo->start_date > $currentDate || $promo->end_date < $currentDate) {
            return $this->respondInternalError(__('Promo code has expired.'));
        }

        // Check if usage limit is exceeded
        if ($promo->used_count >= $promo->usage_limit) {
            return $this->respondInternalError(__('Promo code usage limit reached.'));
        }

        // Promo code is valid
        return $this->respond($promo, [], true, __('Promo code applied successfully.'));
    }

    public function chargePrice(Request $request)
    {
        $request->validate([
            "type" => "required|in:certificate,video",
            "stripe_token" => "required_if:type,certificate",
            "chapter_id" => "nullable",
            "certificate_id" => "required_if:type,certificate",
        ]);

        if ($request->type === 'video') {
            return $this->respond([], [], true, __('Chapter video rewatch is enabled without any additional payment.'));
        }

        try {
            $price = certificatePrice();
            $stripeSecret = config('services.stripe.secret');
            if (empty($stripeSecret)) {
                return $this->respondInternalError(__('Stripe is not configured. Set STRIPE_SECRET in your .env file.'));
            }

            DB::beginTransaction();
            Stripe::setApiKey($stripeSecret);
            $charge = Charge::create([
                'amount' => $price * 100,
                'currency' => 'usd',
                'description' => 'CertificatePayment',
                'source' => $request->stripe_token,
            ]);
            Payment::create([
                'chapter_id' => null,
                'certificate_id' => $request->certificate_id,
                'price' => $price,
                'type' => $request->type,
                'stripe_charge_id' => $charge->id,
            ]);

            DB::commit();
            return $this->respond($charge, [], true, __('Payment successful.'));
        } catch (Exception $ex) {
            DB::rollBack();
            return $this->respondInternalError($ex->getMessage());
        }
    }
}
