<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Otp\BookingOtpService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicController extends Controller
{
    public function requestBookingOtp(Request $request, BookingOtpService $otp)
    {
        $data = $request->validate([
            'channel' => ['required', Rule::in(['phone','email'])],
            'full_name' => ['required','string','max:255'],
            'phone' => ['required','string','max:30'],
            'email' => ['required_if:channel,email','nullable','email','max:255'],
            'date_of_birth' => ['required','date','before_or_equal:today'],
            'gender' => ['nullable', Rule::in(['male','female','other'])],
            'code' => ['prohibited'],
        ]);
        return response()->json($otp->request($request, $data));
    }

    public function verifyBookingOtp(Request $request, BookingOtpService $otp)
    {
        $data = $request->validate([
            'channel' => ['required', Rule::in(['phone','email'])],
            'full_name' => ['required','string','max:255'],
            'phone' => ['required','string','max:30'],
            'email' => ['required_if:channel,email','nullable','email','max:255'],
            'date_of_birth' => ['required','date','before_or_equal:today'],
            'gender' => ['nullable', Rule::in(['male','female','other'])],
            'code' => ['required','digits:6'],
        ]);
        return response()->json($otp->verify($request, $data), 201);
    }
}