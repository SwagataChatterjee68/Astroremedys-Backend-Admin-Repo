<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * POST /api/otp/verify — exchange a server-verified OTP for a single-use otp_token
 * (Phase 2B apps send it to login/registration endpoints instead of the raw OTP).
 */
class OtpController extends Controller
{
    public function verify(Request $req)
    {
        $validator = Validator::make($req->all(), [
            'contactNo' => 'required|string|min:10|max:15',
            'otp' => 'required|digits:6',
            'purpose' => 'required|string|in:' . implode(',', (array) config('otp.token_purposes')),
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 400, 'message' => $validator->errors()->first()], 400);
        }

        $result = OtpService::verify($req->contactNo, $req->otp, $req->purpose);
        if ($result !== 'ok') {
            $http = $result === 'locked' ? 429 : 400;
            return response()->json(['status' => $http, 'message' => OtpService::message($result)], $http);
        }

        return response()->json([
            'status' => 200,
            'message' => 'OTP verified',
            'otp_token' => OtpService::issueToken($req->contactNo, $req->purpose),
            'expires_in' => (int) config('otp.token_ttl', 600),
        ], 200);
    }
}
