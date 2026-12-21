<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\ConsultationBooking;
use App\Models\ConsultationCallAttempt;
use App\Models\User;
use App\Models\Astrologer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;

echo "=================================================================\n";
echo " ASTROLOGER PHASE 4: SCHEDULED INCOMING CALL APIS TEST SUITE    \n";
echo "=================================================================\n\n";

// Astrologer 111 (User 200)
$user111 = User::find(200);
$token111 = JWTAuth::fromUser($user111);

// Astrologer 96 (User 181 - Unauthorized for Astro 111)
$user96 = User::find(181);
$token96 = JWTAuth::fromUser($user96);

// Customer User
$customerUser = User::find(161) ?? User::first();

// Helper to make live HTTP requests
function callApi($endpoint, $payload, $token) {
    $url = "https://astroremedys.com/api/" . $endpoint;
    $ch = curl_init($url);
    $headers = [
        'Content-Type: application/json',
        'Accept: application/json',
    ];
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [
        'code' => $httpCode,
        'data' => json_decode($response, true),
        'raw'  => $response
    ];
}

// Helper to create test booking and ringing attempt
function createBookingAndAttempt($isReiki, $astroId, $userId, $callType = 'video', $elapsedSecondsAgo = 5) {
    $channelName = 'consultation_test_' . rand(10000, 99999) . '_' . time();
    $booking = ConsultationBooking::create([
        'user_id' => $userId,
        'astrologer_id' => $astroId,
        'consultation_service_id' => $isReiki ? 4 : 13,
        'is_reiki' => $isReiki ? 1 : 0,
        'booking_date' => Carbon::today()->toDateString(),
        'booking_time' => Carbon::now()->subMinutes(5)->toTimeString(),
        'duration' => 30,
        'amount' => 200.00,
        'total_amount' => 200.00,
        'payment_method' => 'wallet',
        'payment_status' => 'paid',
        'status' => 'confirmed',
        'practitioner_acceptance' => 'accepted',
        'session_status' => 'ringing',
        'channel_name' => $channelName,
        'session_channel' => $callType === 'audio' ? 'agora_call' : 'agora_video',
        'call_initiated_at' => Carbon::now()->subSeconds($elapsedSecondsAgo),
    ]);

    $attempt = ConsultationCallAttempt::create([
        'booking_id' => $booking->id,
        'attempt_number' => 1,
        'channel_name' => $channelName,
        'call_type' => $callType,
        'status' => 'ringing',
        'initiated_at' => Carbon::now()->subSeconds($elapsedSecondsAgo),
    ]);

    return [$booking, $attempt];
}

$results = [];

// -------------------------------------------------------------
// TEST 1: Incoming Consultation Call (is_reiki = 0)
// -------------------------------------------------------------
echo "1. Testing Incoming Consultation Call (is_reiki = 0)...\n";
list($b1, $att1) = createBookingAndAttempt(0, 111, $customerUser->id, 'video', 10);
$res1 = callApi('getIncomingScheduledCalls', ['booking_id' => $b1->id, 'attempt_id' => $att1->id], $token111);
$d1 = $res1['data']['data'] ?? [];
$pass1 = $res1['code'] === 200 
    && ($d1['attempt_id'] ?? 0) === $att1->id 
    && ($d1['booking_id'] ?? 0) === $b1->id
    && ($d1['status'] ?? '') === 'ringing'
    && ($d1['is_reiki'] ?? -1) === 0
    && ($d1['service_type'] ?? '') === 'consultation'
    && ($d1['call_type'] ?? '') === 'video'
    && ($d1['call_type_numeric'] ?? 0) === 11
    && isset($d1['expires_in_seconds'])
    && !empty($d1['customer']['name']);
echo "   Status: {$res1['code']}\n";
echo "   Service Type: " . ($d1['service_type'] ?? 'N/A') . ", Call Type: " . ($d1['call_type'] ?? 'N/A') . " (numeric: " . ($d1['call_type_numeric'] ?? 'N/A') . ")\n";
echo "   Expires in: " . ($d1['expires_in_seconds'] ?? 'N/A') . "s, Customer: " . ($d1['customer']['name'] ?? 'N/A') . "\n";
echo "   Result: " . ($pass1 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Incoming Consultation Call'] = $pass1;

// -------------------------------------------------------------
// TEST 2: Incoming Reiki Call (is_reiki = 1)
// -------------------------------------------------------------
echo "2. Testing Incoming Reiki Call (is_reiki = 1, audio)...\n";
list($b2, $att2) = createBookingAndAttempt(1, 111, $customerUser->id, 'audio', 10);
$res2 = callApi('getIncomingScheduledCalls', ['booking_id' => $b2->id, 'attempt_id' => $att2->id], $token111);
$d2 = $res2['data']['data'] ?? [];
$pass2 = $res2['code'] === 200 
    && ($d2['attempt_id'] ?? 0) === $att2->id 
    && ($d2['is_reiki'] ?? -1) === 1
    && ($d2['service_type'] ?? '') === 'reiki'
    && ($d2['call_type'] ?? '') === 'audio'
    && ($d2['call_type_numeric'] ?? 0) === 10;
echo "   Status: {$res2['code']}\n";
echo "   Service Type: " . ($d2['service_type'] ?? 'N/A') . ", Call Type: " . ($d2['call_type'] ?? 'N/A') . " (numeric: " . ($d2['call_type_numeric'] ?? 'N/A') . ")\n";
echo "   Result: " . ($pass2 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Incoming Reiki Call'] = $pass2;

// -------------------------------------------------------------
// TEST 3: Correct Astrologer Authorization
// -------------------------------------------------------------
echo "3. Testing Correct Astrologer Authorization (Astrologer 111 accessing assigned booking)...\n";
$res3 = callApi('getIncomingScheduledCalls', ['booking_id' => $b1->id], $token111);
$pass3 = $res3['code'] === 200 && ($res3['data']['status'] ?? 0) === 200;
echo "   Status: {$res3['code']}, Message: " . ($res3['data']['message'] ?? 'N/A') . "\n";
echo "   Result: " . ($pass3 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Correct Authorization'] = $pass3;

// -------------------------------------------------------------
// TEST 4: Unauthorized Astrologer (Astrologer 96 attempting access)
// -------------------------------------------------------------
echo "4. Testing Unauthorized Astrologer (Astrologer 96 attempting to access Astro 111's call)...\n";
$res4 = callApi('getIncomingScheduledCalls', [
    'booking_id' => $b1->id,
    'attempt_id' => $att1->id,
    'astrologer_id' => 111 // Body injection attempt must be ignored!
], $token96);
$pass4 = ($res4['code'] === 403 || ($res4['data']['status'] ?? 0) === 403);
echo "   Status: {$res4['code']}, Message: " . ($res4['data']['message'] ?? 'N/A') . "\n";
echo "   Result: " . ($pass4 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Unauthorized Astrologer'] = $pass4;

// -------------------------------------------------------------
// TEST 5: Invalid Booking ID
// -------------------------------------------------------------
echo "5. Testing Invalid Booking ID (booking_id = 9999999)...\n";
$res5 = callApi('acceptScheduledCall', ['booking_id' => 9999999, 'attempt_id' => 1], $token111);
$pass5 = ($res5['code'] === 404 || ($res5['data']['status'] ?? 0) === 404);
echo "   Status: {$res5['code']}, Message: " . ($res5['data']['message'] ?? 'N/A') . "\n";
echo "   Result: " . ($pass5 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Invalid Booking ID'] = $pass5;

// -------------------------------------------------------------
// TEST 6: Invalid Attempt ID
// -------------------------------------------------------------
echo "6. Testing Invalid Attempt ID (attempt_id = 9999999)...\n";
$res6 = callApi('acceptScheduledCall', ['booking_id' => $b1->id, 'attempt_id' => 9999999], $token111);
$pass6 = ($res6['code'] === 404 || ($res6['data']['status'] ?? 0) === 404);
echo "   Status: {$res6['code']}, Message: " . ($res6['data']['message'] ?? 'N/A') . "\n";
echo "   Result: " . ($pass6 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Invalid Attempt ID'] = $pass6;

// -------------------------------------------------------------
// TEST 7: Expired Attempt (> 60s Ringing Timeout)
// -------------------------------------------------------------
echo "7. Testing Expired Attempt (Attempt initiated 120s ago)...\n";
list($bExp, $attExp) = createBookingAndAttempt(0, 111, $customerUser->id, 'video', 120);
$res7 = callApi('acceptScheduledCall', ['booking_id' => $bExp->id, 'attempt_id' => $attExp->id], $token111);
$attExpFresh = $attExp->fresh();
$pass7 = ($res7['code'] === 400 || ($res7['data']['status'] ?? 0) === 400)
    && str_contains(strtolower($res7['data']['message'] ?? ''), 'expired')
    && $attExpFresh->status === 'unanswered';
echo "   Status: {$res7['code']}, Message: " . ($res7['data']['message'] ?? 'N/A') . "\n";
echo "   Updated Attempt Status: {$attExpFresh->status}\n";
echo "   Result: " . ($pass7 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Expired Attempt'] = $pass7;

// -------------------------------------------------------------
// TEST 8: Duplicate Acceptance
// -------------------------------------------------------------
echo "8. Testing Duplicate Acceptance...\n";
list($b8, $att8) = createBookingAndAttempt(0, 111, $customerUser->id, 'video', 5);
$firstAccept = callApi('acceptScheduledCall', ['booking_id' => $b8->id, 'attempt_id' => $att8->id], $token111);
$dupAccept = callApi('acceptScheduledCall', ['booking_id' => $b8->id, 'attempt_id' => $att8->id], $token111);
$pass8 = $firstAccept['code'] === 200 
    && ($firstAccept['data']['data']['status'] ?? '') === 'accepted'
    && ($dupAccept['code'] === 400 || ($dupAccept['data']['status'] ?? 0) === 400)
    && str_contains(strtolower($dupAccept['data']['message'] ?? ''), 'already been accepted');
echo "   First Accept Status: {$firstAccept['code']}\n";
echo "   Duplicate Accept Status: {$dupAccept['code']}, Message: " . ($dupAccept['data']['message'] ?? 'N/A') . "\n";
echo "   Result: " . ($pass8 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Duplicate Acceptance'] = $pass8;

// -------------------------------------------------------------
// TEST 9: Duplicate Rejection
// -------------------------------------------------------------
echo "9. Testing Duplicate Rejection...\n";
list($b9, $att9) = createBookingAndAttempt(0, 111, $customerUser->id, 'video', 5);
$firstReject = callApi('rejectScheduledCall', [
    'booking_id' => $b9->id, 
    'attempt_id' => $att9->id, 
    'reason' => 'Declined call attempt'
], $token111);
$dupReject = callApi('rejectScheduledCall', [
    'booking_id' => $b9->id, 
    'attempt_id' => $att9->id, 
    'reason' => 'Declined again'
], $token111);
$pass9 = $firstReject['code'] === 200 
    && ($firstReject['data']['data']['status'] ?? '') === 'rejected'
    && ($dupReject['code'] === 400 || ($dupReject['data']['status'] ?? 0) === 400)
    && str_contains(strtolower($dupReject['data']['message'] ?? ''), 'already been rejected');
echo "   First Reject Status: {$firstReject['code']}\n";
echo "   Duplicate Reject Status: {$dupReject['code']}, Message: " . ($dupReject['data']['message'] ?? 'N/A') . "\n";
echo "   Result: " . ($pass9 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Duplicate Rejection'] = $pass9;

// -------------------------------------------------------------
// TEST 10: Rejection Without Cancelling Booking
// -------------------------------------------------------------
echo "10. Testing Rejection Without Cancelling Booking...\n";
list($b10, $att10) = createBookingAndAttempt(0, 111, $customerUser->id, 'video', 5);
$res10 = callApi('rejectScheduledCall', [
    'booking_id' => $b10->id, 
    'attempt_id' => $att10->id,
    'reason' => 'Astrologer temporarily busy'
], $token111);
$b10Fresh = $b10->fresh();
$att10Fresh = $att10->fresh();
$pass10 = $res10['code'] === 200 
    && $att10Fresh->status === 'rejected'
    && $b10Fresh->status === 'confirmed'            // BOOKING REMAINS CONFIRMED
    && $b10Fresh->practitioner_acceptance === 'accepted' // ACCEPTANCE REMAINS ACCEPTED
    && $b10Fresh->session_status === 'ready';        // SESSION READY FOR RETRY
echo "   Attempt Status: {$att10Fresh->status}\n";
echo "   Booking Status: {$b10Fresh->status} (confirmed), Practitioner Acceptance: {$b10Fresh->practitioner_acceptance}\n";
echo "   Session Status: {$b10Fresh->session_status} (ready for retry)\n";
echo "   Result: " . ($pass10 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Rejection Without Cancelling Booking'] = $pass10;

// -------------------------------------------------------------
// TEST 11: Rejection Without Refund
// -------------------------------------------------------------
echo "11. Testing Rejection Without Refund...\n";
$walletBefore = DB::table('user_wallets')->where('userId', $customerUser->id)->value('amount') ?? 0;
list($b11, $att11) = createBookingAndAttempt(0, 111, $customerUser->id, 'video', 5);
$res11 = callApi('rejectScheduledCall', [
    'booking_id' => $b11->id, 
    'attempt_id' => $att11->id,
    'reason' => 'Call attempt declined'
], $token111);
$walletAfter = DB::table('user_wallets')->where('userId', $customerUser->id)->value('amount') ?? 0;
$b11Fresh = $b11->fresh();
$pass11 = $res11['code'] === 200 
    && (float)$walletBefore === (float)$walletAfter // WALLET UNCHANGED
    && (float)($b11Fresh->refund_amount ?? 0) === 0.0 // NO REFUND PROCESSED
    && $b11Fresh->refund_status !== 'refunded';
echo "   Wallet Before: ₹{$walletBefore}, Wallet After: ₹{$walletAfter}\n";
echo "   Booking Refund Status: " . ($b11Fresh->refund_status ?? 'none') . ", Refund Amount: " . ($b11Fresh->refund_amount ?? '0') . "\n";
echo "   Result: " . ($pass11 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Rejection Without Refund'] = $pass11;

// -------------------------------------------------------------
// TEST 12: Acceptance Without Starting Session Timer
// -------------------------------------------------------------
echo "12. Testing Acceptance Without Starting Session Timer...\n";
list($b12, $att12) = createBookingAndAttempt(0, 111, $customerUser->id, 'video', 5);
$res12 = callApi('acceptScheduledCall', ['booking_id' => $b12->id, 'attempt_id' => $att12->id], $token111);
$b12Fresh = $b12->fresh();
$att12Fresh = $att12->fresh();
$pass12 = $res12['code'] === 200 
    && $att12Fresh->status === 'accepted'
    && !empty($att12Fresh->accepted_at)
    && !empty($b12Fresh->call_accepted_at)
    && empty($b12Fresh->session_start_time)         // SESSION TIMER NOT STARTED
    && empty($b12Fresh->actual_duration)            // DURATION NOT RECORDED
    && empty($b12Fresh->customer_joined_at)         // RTC NOT CONNECTED
    && empty($b12Fresh->astrologer_joined_at)       // RTC NOT CONNECTED
    && $b12Fresh->settlement_status !== 'settled'   // NOT SETTLED
    && $b12Fresh->status === 'confirmed';           // NOT COMPLETED
echo "   Attempt Status: {$att12Fresh->status}\n";
echo "   Booking call_accepted_at: {$b12Fresh->call_accepted_at}\n";
echo "   session_start_time: " . ($b12Fresh->session_start_time ?? 'null (TIMER NOT STARTED)') . "\n";
echo "   actual_duration: " . ($b12Fresh->actual_duration ?? 'null') . "\n";
echo "   settlement_status: " . ($b12Fresh->settlement_status ?? 'null (NO SETTLEMENT)') . "\n";
echo "   Result: " . ($pass12 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Acceptance Without Starting Timer'] = $pass12;

// -------------------------------------------------------------
// TEST 13: Customer Notification on Accept & Reject
// -------------------------------------------------------------
echo "13. Testing Customer Notifications on Call Events...\n";
$lastAcceptHistory = DB::table('scheduled_booking_histories')
    ->where('booking_id', $b12->id)
    ->where('action', 'call_accepted')
    ->first();
$lastRejectHistory = DB::table('scheduled_booking_histories')
    ->where('booking_id', $b10->id)
    ->where('action', 'call_attempt_rejected')
    ->first();
$pass13 = !empty($lastAcceptHistory) && !empty($lastRejectHistory);
echo "   Call Accepted History Recorded: " . ($lastAcceptHistory ? "YES (#{$lastAcceptHistory->id})" : "NO") . "\n";
echo "   Call Rejected History Recorded: " . ($lastRejectHistory ? "YES (#{$lastRejectHistory->id})" : "NO") . "\n";
echo "   Result: " . ($pass13 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Customer Notifications & Audit'] = $pass13;

// Summary Table
echo "=================================================================\n";
echo "                       TEST SUMMARY                              \n";
echo "=================================================================\n";
$allPassed = true;
foreach ($results as $name => $passed) {
    echo sprintf("%-38s : %s\n", $name, $passed ? "PASSED [OK]" : "FAILED [X]");
    if (!$passed) $allPassed = false;
}
echo "=================================================================\n";
echo "OVERALL VERDICT: " . ($allPassed ? "ALL 13 TESTS PASSED SUCCESSFULLY!" : "SOME TESTS FAILED!") . "\n";
echo "=================================================================\n";

// Cleanup test bookings
$cleanIds = [$b1->id, $b2->id, $bExp->id, $b8->id, $b9->id, $b10->id, $b11->id, $b12->id];
ConsultationCallAttempt::whereIn('booking_id', $cleanIds)->delete();
ConsultationBooking::whereIn('id', $cleanIds)->delete();
DB::table('scheduled_booking_histories')->whereIn('booking_id', $cleanIds)->delete();
echo "Temporary test bookings and call attempts cleaned up.\n";
