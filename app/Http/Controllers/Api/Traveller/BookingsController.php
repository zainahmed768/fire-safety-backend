<?php

namespace App\Http\Controllers\Api\Traveller;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\StorePropertyRequest;
use App\Http\Requests\UpdateBidStatusRequest;
use App\Http\Requests\UpdatePropertyDateRequest;
use App\Models\Bid;
use App\Models\BidStatus;
use App\Models\BidStatusProperty;
use App\Models\Booking;
use App\Models\PropertyListing;
use App\Models\UnavailableDate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use App\Services\SquareService;


class BookingsController extends BaseController
{
    protected $squareService;

    public function __construct(SquareService $squareService)
    {
        $this->squareService = $squareService;
    }

    public function index(Request $request)
    {
        try {
            $currentDate = Carbon::now();
            $pastBookings = Booking::orderBy('id', 'desc')
                ->with('traveller', 'property_owner', 'property.tags', 'bid.viewPreferenceRelation')
                ->where('traveller_id', $request->user()->id)
                ->where(function ($query) use ($currentDate) {
                    $query->where('status', 'cancelled')
                        ->orWhere('check_out_date', '<', $currentDate);
                })
                ->get();
//            $upcomingBookings = Booking::orderBy('id','desc')->with('traveller','property_owner','property.tags','bid')->where('traveller_id',$request->user()->id)
//                ->where(function ($query){
//                    $query->where('status','!=','cancelled');
//                })->orwhere(function ($query) use ($currentDate){
//                    $query->where('check_in_date', '>', $currentDate);
//                })->get();
            $upcomingBookings = Booking::with('traveller', 'property_owner', 'property.tags', 'bid.viewPreferenceRelation')
                ->where('traveller_id', $request->user()->id)
                ->where(function ($query) use ($currentDate) {
                    $query->where('status', null)
                        ->where('check_in_date', '>', $currentDate);
                })
                ->orderBy('id', 'desc')
                ->get();
            $progressBookings = Booking::orderBy('id','desc')->with('traveller','property_owner','property.tags','bid.viewPreferenceRelation')->where('traveller_id',$request->user()->id)
                ->where('check_in_date', '<=', $currentDate)->where('check_out_date', '>', $currentDate)->where('status',null)->get();
            return $this->respond( [
                'past_bookings' => $pastBookings,
                'upcoming_bookings' => $upcomingBookings,
                'progress_bookings' => $progressBookings,
            ], [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function show(Request $request)
    {
        try {
            $getUserData = Booking::with('traveller','property_owner','property.tags','bid.viewPreferenceRelation')->find($request->id);
            if (!$getUserData) {
                return $this->respondNotFound();
            }
            return $this->respond($getUserData, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function store(StoreBookingRequest $request)
    {
        try {
            DB::beginTransaction();
            $property = PropertyListing::find($request->property_id);
            if (!$property) {
                return $this->respondNotFound('Property Not Found');
            }

            $bid = Bid::find($request->bid_id);
            if (!$bid) {
                return $this->respondNotFound('Bid Not Found');
            }

            $subtotal = $bid->number_of_nights * $bid->price_per_night;

            $commissionRate = 0.10; // 10% commission
            $bidStatus = BidStatus::where('status','accept')->where('bid_id',$request->bid_id)->first();
            if ($bidStatus->is_discount == true) {
                $total = $subtotal - ($subtotal * ($bidStatus->discount / 100));
            } else {
                $total = $subtotal;
            }
            $adminCommission = $total * $commissionRate;

            $data = [
                'traveller_id' => $request->user()->id,
                'property_owner_id' => $property->user_id,
                'property_id' => $request->property_id,
                'bid_id' => $request->bid_id,
                'check_in_date' => $bid->checkin,
                'check_out_date' => $bid->checkout,
                'nights' => $bid->number_of_nights,
                'price_per_nights' => $bid->price_per_night,
                'discount' => $bidStatus->discount,
                'discount_type' => $bidStatus->discount_type,
                'booking_date' => date('Y-m-d'),
                'total' => $total,
                'subtotal' => $subtotal,
                'admin_commission' => $adminCommission,
                'amount_owned_by_me' => $total - $adminCommission,
            ];

            $d = Booking::create($data);

            $getUserData = Bid::where('id',$request->bid_id)->update(['status'=>'accept']);

            $result = $this->squareService->createPayment($request->token, $total, $d->id);
            DB::commit();
            return $this->respond($d, [], true, 'Booking Created Successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function cancel(Request $request)
    {
        try {
            $result = $this->squareService->refund($request->id);
            return $this->respond($result, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }
}
