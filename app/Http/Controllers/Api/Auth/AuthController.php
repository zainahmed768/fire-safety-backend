<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Api\BaseController as BaseController;
use App\Mail\OtpEmail;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

/**
 * @group User Authentication
 *
 * APIs for User Authentioncation
 */
class AuthController extends BaseController
{
    private $userRepository;

    public function __construct(User $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function register(Request $request)
    {

        DB::beginTransaction();

        try {
            $validator = Validator::make($request->all(), [
                'first_name' => 'required',
                'last_name' => 'required',
                // 'email' => 'required|email:rfc,dns|unique:users,email',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|min:8',
                'confirm_password' => 'required|same:password',
                'role' => 'required',
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest($validator->errors());
            }

            $random = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            $otp_time = now();
            $userData = [
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'phone' => $request->phone ?? '',
                'email' => $request->email,
                'password' => bcrypt($request->password),
                'otp' => $random,
                'role' => $request->role,
                'otp_time' => $otp_time,
                'created_by' => $request->created_by ?? null,
            ];

            $name = $request->first_name . ' ' . $request->last_name;
            $user = $this->userRepository->create($userData);

            Mail::to($request->email)->send(new OtpEmail(
                $name,
                $request->email,
                $random
            ));

            DB::commit();
            return $this->respond(
                [],
                [],
                true,
                'We have Sent OTP on email!'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }

    // public function verifyOtp(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'otp' => 'required',
    //         'email' => 'required',
    //     ]);

    //     if ($validator->fails()) {
    //         return $this->respondBadRequest($validator->errors());
    //     }

    //     try {
    //         $otp = str_pad(trim((string) $request->otp), 4, '0', STR_PAD_LEFT);
    //         $email = $request->email;
    //         $data = User::where(
    //             [
    //                 'otp' => $otp,
    //                 'email' => $email,
    //             ]
    //         )->first();
    //         if (isset($data)) {
    //             $end = Carbon::parse($data->otp_time);
    //             $current = Carbon::now();
    //             $length = $end->diffInMinutes($current);

    //             if ($length <= 1) {

    //                 User::where('id', $data->id)->update(['email_verified_at' => date('Y-m-d H:i:s'), 'otp' => null, 'otp_time' => null]);

    //                 return $this->respond([], [], true, 'Your OTP is successfully matched');
    //             } else {
    //                 return $this->respondBadRequest([], false, __('OTP Expired.'));
    //             }
    //         }

    //         return $this->respondBadRequest([], false, __('OTP Does not matched.'));
    //     } catch (\Exception $e) {
    //         return $this->respondInternalError($e->getMessage());
    //     }
    // }


    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'otp' => 'required',
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return $this->respondBadRequest($validator->errors());
        }

        try {
            $email = $request->email;
            $otp = trim((string) $request->otp);

            // Temporary development OTP
            if ($otp !== '1234') {
                return $this->respondBadRequest(
                    [],
                    false,
                    'OTP Does not matched.'
                );
            }

            $user = User::where('email', $email)->first();

            if (!$user) {
                return $this->respondBadRequest(
                    [],
                    false,
                    'User not found.'
                );
            }

            if ($user->hasVerifiedEmail()) {
                return $this->respond(
                    [],
                    [],
                    true,
                    'Email is already verified.'
                );
            }

            $user->email_verified_at = now();
            $user->otp = null;
            $user->otp_time = null;
            $user->save();

            return $this->respond(
                [],
                [],
                true,
                'Your OTP is successfully matched'
            );
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }


    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {

            return $this->respondBadRequest($validator->errors());
        } else {
            $credentials = request(['email', 'password']);

            if (!Auth::attempt($credentials)) {
                return $this->respondUnauthorized(['Invalid Email and Password']);
            }

            $user = User::whereEmail($request->email)->first();

            if (!Hash::check($request->password, $user->password)) {
                return $this->respondUnauthorized([], false, 'The password you entered is incorrect.');
            }

            if (!$user->hasVerifiedEmail()) {
                return $this->respondUnauthorized([], false, 'You must verify your email before login.');
            }

            $accessToken = $user->createToken('authToken')->plainTextToken;
            return $this->respond(
                ['accessToken' => 'Bearer ' . $accessToken, 'token' => $accessToken, 'user' => $user],
                [],
                true,
                'Success!'
            );
        }
    }

    public function logout()
    {
        try {
            auth()->user()->tokens()->delete();
            return $this->respond(
                [],
                [],
                true,
                'Success!'
            );
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function sendOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|email:filter',
        ]);

        if ($validator->fails()) {
            return $this->respondBadRequest($validator->errors());
        }

        $customer = User::Where(['email' => $request['email']])->first();

        if ($customer) {
            $otp = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            //$otp = 1234;
            $otp_time = now();
            $data = [
                'otp_time' => $otp_time,
                'otp' => $otp,
            ];

            DB::table('users')->where('id', $customer->id)->update($data);

            $data['name'] = $customer['first_name'] . ' ' . $customer['last_name'];

            Mail::to($request->email)->send(new OtpEmail(
                $data['name'],
                $request->email,
                $otp
            ));

            return $this->respond($data, [], true, 'An OTP code has been sent to your email address.');
        }
        return $this->respondBadRequest([], false, __('Email address does not exist'));
    }

    public function submitOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'otp' => 'required',
            'email' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->respondBadRequest($validator->errors());
        }

        try {
            $otp = str_pad(trim((string) $request->otp), 4, '0', STR_PAD_LEFT);
            $data = DB::table('users')
                ->where(
                    [
                        'email' => $request['email'],
                        'otp' => $otp,
                    ]
                )->first();

            if (isset($data)) {
                return $this->respond([], [], true, 'Your OTP is successfully matched. now you can change password');
            }

            return $this->respondBadRequest([], false, __('OTP Does not matched.'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function reset_password_submit(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'password' => 'required|min:8|required_with:confirm_password|same:confirm_password|regex:/^.*(?=.{3,})(?=.*[a-zA-Z])(?=.*[0-9])(?=.*[\d\x])(?=.*[!$#%]).*$/',
            'confirm_password' => 'min:8',
            'otp' => 'required',
        ], [
            'password.required' => 'The password is required.',
            'password.regex' => 'The password must be at least 8 characters long and include at least one uppercase letter, one lowercase letter, one number, and one special character.',
        ]);

        if ($validator->fails()) {
            return $this->respondBadRequest($validator->errors());
        }

        $otp = str_pad(trim((string) $request->otp), 4, '0', STR_PAD_LEFT);
        $data = DB::table('users')->where(['otp' => $otp, 'email' => $request['email']])->first();
        if (isset($data)) {
            DB::table('users')->where(['email' => $data->email])->update([
                'password' => bcrypt($request['confirm_password']),
                'otp' => null,
                'otp_time' => null,
            ]);

            return $this->respond([], [], true, 'Password reset successfully.');
        }

        return $this->respondBadRequest([], false, __('Something went wrong, No record found.'));
    }

    public function changePassword(Request $request)
    {
        // Validate the input
        $validated = $request->validate([
            'old_password' => ['required'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'], // 'confirmed' checks for new_password_confirmation
        ]);

        try {
            $user = Auth::user();

            // Check if the old password matches the current password
            if (!Hash::check($validated['old_password'], $user->password)) {
                $validator = Validator::make([], []);
                $validator->errors()->add('password', 'The old password is incorrect.');
                return $this->respondBadRequest($validator->errors());
            }

            // Update the password
            $user->update([
                'password' => Hash::make($validated['new_password']),
            ]);

            return $this->respond($user, [], true, 'Password change successfully.');
        } catch (Exception $e) {
            // Log the exception
            Log::error('Password change failed: ' . $e->getMessage(), [
                'user_id' => Auth::id(),
            ]);
            return $this->respondInternalError($e->getMessage());
        }
    }
}
