<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Services\AccountDeletionService;
use App\Services\OtpService;
use App\Support\PhoneAccountLookup;
use App\Support\PhoneNumberNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PublicAccountDeletionController extends Controller
{
    private const OTP_PURPOSE = 'public_account_deletion';

    /**
     * Step 1: Send OTP to a registered Customer or Astrologer mobile number.
     */
    public function sendOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'contactNo' => 'required|string|max:20',
            'accountType' => 'required|in:customer,astrologer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $phone10 = PhoneNumberNormalizer::normalizeForLookup((string) $request->input('contactNo'));
        if (!preg_match('/^[6-9][0-9]{9}$/', $phone10)) {
            return response()->json([
                'status' => 422,
                'message' => 'Please enter a valid 10-digit mobile number.',
            ], 422);
        }

        $accountType = (string) $request->input('accountType');
        $target = $this->findActiveTarget($phone10, $accountType);
        if (!$target) {
            return response()->json([
                'status' => 404,
                'message' => 'No active ' . $accountType . ' account found for this mobile number.',
            ], 404);
        }

        if ($limitMsg = OtpService::hitSendLimit($phone10)) {
            return response()->json([
                'status' => 429,
                'message' => $limitMsg,
            ], 429);
        }

        $otp = OtpService::generate();
        OtpService::record($phone10, $otp, self::OTP_PURPOSE);
        $smsResult = OtpService::sendSms($phone10, $otp);

        if (empty($smsResult['ok'])) {
            return response()->json([
                'status' => 502,
                'message' => 'Unable to send OTP via SMS right now. Please try again later or contact astroremedys5@gmail.com.',
            ], 502);
        }

        return response()->json([
            'status' => 200,
            'message' => 'OTP sent to your registered mobile number.',
            'phone10' => $phone10,
        ], 200);
    }

    /**
     * Step 2: Verify OTP and issue a single-use deletion token.
     */
    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'contactNo' => 'required|string|max:20',
            'accountType' => 'required|in:customer,astrologer',
            'otp' => 'required|digits:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $phone10 = PhoneNumberNormalizer::normalizeForLookup((string) $request->input('contactNo'));
        $accountType = (string) $request->input('accountType');

        $target = $this->findActiveTarget($phone10, $accountType);
        if (!$target) {
            return response()->json([
                'status' => 404,
                'message' => 'No active ' . $accountType . ' account found for this mobile number.',
            ], 404);
        }

        $result = OtpService::verify($phone10, (string) $request->input('otp'), self::OTP_PURPOSE);
        if ($result !== 'ok') {
            return response()->json([
                'status' => 400,
                'message' => OtpService::message($result),
            ], 400);
        }

        $otpToken = OtpService::issueToken($phone10, self::OTP_PURPOSE);
        if (empty($otpToken)) {
            return response()->json([
                'status' => 500,
                'message' => 'Unable to verify OTP session. Please request a new OTP.',
            ], 500);
        }

        return response()->json([
            'status' => 200,
            'message' => 'OTP verified. Please complete the confirmations to delete your account.',
            'otp_token' => $otpToken,
            'accountType' => $accountType,
        ], 200);
    }

    /**
     * Step 3: Execute deletion after OTP verification and 3 explicit confirmations.
     */
    public function confirmDelete(Request $request, AccountDeletionService $deletionService)
    {
        $validator = Validator::make($request->all(), [
            'contactNo' => 'required|string|max:20',
            'accountType' => 'required|in:customer,astrologer',
            'otp_token' => 'required|string',
            'confirmations' => 'required|integer|min:3|max:3',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $phone10 = PhoneNumberNormalizer::normalizeForLookup((string) $request->input('contactNo'));
        $accountType = (string) $request->input('accountType');

        if (!OtpService::consumeToken((string) $request->input('otp_token'), $phone10, self::OTP_PURPOSE)) {
            return response()->json([
                'status' => 401,
                'message' => 'Your verification session expired or is invalid. Please verify OTP again.',
            ], 401);
        }

        $target = $this->findActiveTarget($phone10, $accountType);
        if (!$target) {
            return response()->json([
                'status' => 404,
                'message' => 'Account not found or already deleted.',
            ], 404);
        }

        if ($accountType === 'customer') {
            $result = $deletionService->deleteCustomer((int) $target['userId'], null, true);
        } else {
            $result = $deletionService->deleteAstrologer((int) $target['astrologerId'], (int) $target['userId'], null, true);
        }

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['status']);
    }

    private function findActiveTarget(string $phone10, string $accountType): ?array
    {
        if ($phone10 === '') {
            return null;
        }

        if ($accountType === 'customer') {
            $user = PhoneAccountLookup::findCustomerByContactNo($phone10);
            return $user ? ['userId' => (int) $user->id] : null;
        }

        $astrologer = DB::table('astrologers')
            ->join('users', 'astrologers.userId', '=', 'users.id')
            ->where('astrologers.contactNo', $phone10)
            ->where('astrologers.isDelete', 0)
            ->whereNull('astrologers.deleted_at')
            ->where('users.isDelete', 0)
            ->whereNull('users.deleted_at')
            ->select('astrologers.id as astrologerId', 'astrologers.userId as userId')
            ->orderBy('astrologers.id', 'asc')
            ->first();

        if (!$astrologer) {
            return null;
        }

        return [
            'astrologerId' => (int) $astrologer->astrologerId,
            'userId' => (int) $astrologer->userId,
        ];
    }
}

