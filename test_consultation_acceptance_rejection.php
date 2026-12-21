<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\ConsultationBooking;
use App\Models\User;
use App\Models\Astrologer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;

echo "=================================================================\n";
echo " ASTROLOGER PHASE 2: ACCEPT & REJECT CONSULTATION BOOKING TESTS \n";
echo "=================================================================\n\n";

// 1. Prepare Astrologers & Tokens
$user111 = User::find(200); // Astrologer 111 (Rani Chatterjee)
$token111 = JWTAuth::fromUser($user111);

$user96 = User::find(181); // Astrologer 96 (Dalia Datta - Unauthorized for Astro 111 bookings)
$token96 = JWTAuth::fromUser($user96);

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

$results = [];

// Helper to create test booking
function createTestBooking($isReiki, $astroId, $userId, $amount = 100.00, $paymentStatus = 'paid') {
    return ConsultationBooking::create([
        'user_id' => $userId,
        'astrologer_id' => $astroId,
        'consultation_service_id' => $isReiki ? 4 : 13,
        'is_reiki' => $isReiki ? 1 : 0,
        'booking_date' => Carbon::tomorrow()->toDateString(),
        'booking_time' => '16:00:00',
        'duration' => 30,
        'amount' => $amount,
        'total_amount' => $amount,
        'payment_method' => 'wallet',
        'payment_status' => $paymentStatus,
        'status' => 'pending',
        'practitioner_acceptance' => 'pending',
        'session_status' => 'not_started',
    ]);
}

// -------------------------------------------------------------
// TEST 1: Consultation Acceptance (is_reiki = 0)
// -------------------------------------------------------------
echo "1. Testing Consultation Acceptance (is_reiki = 0)...\n";
$b1 = createTestBooking(0, 111, $customerUser->id);
$res1 = callApi('acceptConsultationBooking', ['booking_id' => $b1->id], $token111);
$b1Fresh = $b1->fresh();
$pass1 = $res1['code'] === 200 
    && $res1['data']['status'] === 200 
    && $b1Fresh->practitioner_acceptance === 'accepted' 
    && $b1Fresh->status === 'confirmed'
    && !empty($b1Fresh->accepted_at);
echo "   Status Code: {$res1['code']}\n";
echo "   API Message: " . ($res1['data']['message'] ?? 'N/A') . "\n";
echo "   Practitioner Acceptance: {$b1Fresh->practitioner_acceptance}\n";
echo "   Booking Status: {$b1Fresh->status}\n";
echo "   Result: " . ($pass1 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Consultation Acceptance'] = $pass1;

// -------------------------------------------------------------
// TEST 2: Reiki Acceptance (is_reiki = 1)
// -------------------------------------------------------------
echo "2. Testing Reiki Acceptance (is_reiki = 1)...\n";
$b2 = createTestBooking(1, 111, $customerUser->id);
$res2 = callApi('acceptConsultationBooking', ['booking_id' => $b2->id], $token111);
$b2Fresh = $b2->fresh();
$pass2 = $res2['code'] === 200 
    && $res2['data']['status'] === 200 
    && $b2Fresh->practitioner_acceptance === 'accepted' 
    && $b2Fresh->status === 'confirmed'
    && !empty($b2Fresh->accepted_at);
echo "   Status Code: {$res2['code']}\n";
echo "   API Message: " . ($res2['data']['message'] ?? 'N/A') . "\n";
echo "   Practitioner Acceptance: {$b2Fresh->practitioner_acceptance}\n";
echo "   Booking Status: {$b2Fresh->status}\n";
echo "   Result: " . ($pass2 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Reiki Acceptance'] = $pass2;

// -------------------------------------------------------------
// TEST 3: Consultation Rejection (is_reiki = 0) with Refund
// -------------------------------------------------------------
echo "3. Testing Consultation Rejection (is_reiki = 0)...\n";
$b3 = createTestBooking(0, 111, $customerUser->id, 150.00, 'paid');
$res3 = callApi('rejectConsultationBooking', [
    'booking_id' => $b3->id,
    'reason' => 'Emergency astrological puja schedule conflict'
], $token111);
$b3Fresh = $b3->fresh();
$pass3 = $res3['code'] === 200 
    && $res3['data']['status'] === 200 
    && $b3Fresh->practitioner_acceptance === 'rejected' 
    && $b3Fresh->status === 'cancelled'
    && $b3Fresh->rejection_reason === 'Emergency astrological puja schedule conflict'
    && $b3Fresh->refund_status === 'refunded'
    && (float)$b3Fresh->refund_amount === 150.00;
echo "   Status Code: {$res3['code']}\n";
echo "   API Message: " . ($res3['data']['message'] ?? 'N/A') . "\n";
echo "   Practitioner Acceptance: {$b3Fresh->practitioner_acceptance}\n";
echo "   Booking Status: {$b3Fresh->status}\n";
echo "   Refund Status: {$b3Fresh->refund_status} (Amount: {$b3Fresh->refund_amount})\n";
echo "   Result: " . ($pass3 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Consultation Rejection'] = $pass3;

// -------------------------------------------------------------
// TEST 4: Reiki Rejection (is_reiki = 1)
// -------------------------------------------------------------
echo "4. Testing Reiki Rejection (is_reiki = 1)...\n";
$b4 = createTestBooking(1, 111, $customerUser->id, 200.00, 'paid');
$res4 = callApi('rejectConsultationBooking', [
    'booking_id' => $b4->id,
    'reason' => 'Practitioner unavailable for distance healing at requested time'
], $token111);
$b4Fresh = $b4->fresh();
$pass4 = $res4['code'] === 200 
    && $res4['data']['status'] === 200 
    && $b4Fresh->practitioner_acceptance === 'rejected' 
    && $b4Fresh->status === 'cancelled'
    && !empty($b4Fresh->rejection_reason);
echo "   Status Code: {$res4['code']}\n";
echo "   API Message: " . ($res4['data']['message'] ?? 'N/A') . "\n";
echo "   Practitioner Acceptance: {$b4Fresh->practitioner_acceptance}\n";
echo "   Booking Status: {$b4Fresh->status}\n";
echo "   Result: " . ($pass4 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Reiki Rejection'] = $pass4;

// -------------------------------------------------------------
// TEST 5: Unauthorized Astrologer (Token Astro != Assigned Astro)
// -------------------------------------------------------------
echo "5. Testing Unauthorized Astrologer (Astrologer 96 attempting to accept Astro 111 booking)...\n";
$b5 = createTestBooking(0, 111, $customerUser->id);
// Astro 96 attempts to accept, even if they inject astrologer_id = 111 into request body
$res5 = callApi('acceptConsultationBooking', [
    'booking_id' => $b5->id,
    'astrologer_id' => 111, // injected body param must be ignored!
], $token96);
$b5Fresh = $b5->fresh();
$pass5 = ($res5['code'] === 403 || $res5['data']['status'] === 403)
    && $b5Fresh->practitioner_acceptance === 'pending';
echo "   Status Code: {$res5['code']}\n";
echo "   API Message: " . ($res5['data']['message'] ?? 'N/A') . "\n";
echo "   Practitioner Acceptance remains: {$b5Fresh->practitioner_acceptance}\n";
echo "   Result: " . ($pass5 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Unauthorized Astrologer'] = $pass5;

// -------------------------------------------------------------
// TEST 6: Duplicate Acceptance
// -------------------------------------------------------------
echo "6. Testing Duplicate Acceptance (Attempting to accept already accepted booking #{$b1->id})...\n";
$res6 = callApi('acceptConsultationBooking', ['booking_id' => $b1->id], $token111);
$pass6 = ($res6['code'] === 400 || $res6['data']['status'] === 400)
    && str_contains($res6['data']['message'] ?? '', 'already been accepted');
echo "   Status Code: {$res6['code']}\n";
echo "   API Message: " . ($res6['data']['message'] ?? 'N/A') . "\n";
echo "   Result: " . ($pass6 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Duplicate Acceptance'] = $pass6;

// -------------------------------------------------------------
// TEST 7: Duplicate Rejection
// -------------------------------------------------------------
echo "7. Testing Duplicate Rejection (Attempting to reject already rejected booking #{$b3->id})...\n";
$res7 = callApi('rejectConsultationBooking', [
    'booking_id' => $b3->id,
    'reason' => 'Another reason'
], $token111);
$pass7 = ($res7['code'] === 400 || $res7['data']['status'] === 400)
    && str_contains($res7['data']['message'] ?? '', 'already been rejected');
echo "   Status Code: {$res7['code']}\n";
echo "   API Message: " . ($res7['data']['message'] ?? 'N/A') . "\n";
echo "   Result: " . ($pass7 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Duplicate Rejection'] = $pass7;

// -------------------------------------------------------------
// TEST 8: Invalid Booking ID
// -------------------------------------------------------------
echo "8. Testing Invalid Booking ID (Non-existent ID 9999999)...\n";
$res8 = callApi('acceptConsultationBooking', ['booking_id' => 9999999], $token111);
$pass8 = ($res8['code'] === 404 || $res8['data']['status'] === 404);
echo "   Status Code: {$res8['code']}\n";
echo "   API Message: " . ($res8['data']['message'] ?? 'N/A') . "\n";
echo "   Result: " . ($pass8 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Invalid Booking ID'] = $pass8;

// -------------------------------------------------------------
// TEST 9: Missing Rejection Reason
// -------------------------------------------------------------
echo "9. Testing Missing Rejection Reason...\n";
$b9 = createTestBooking(0, 111, $customerUser->id);
$res9 = callApi('rejectConsultationBooking', ['booking_id' => $b9->id], $token111);
$b9Fresh = $b9->fresh();
$pass9 = ($res9['code'] === 400 || $res9['data']['status'] === 400)
    && str_contains(strtolower($res9['data']['message'] ?? ''), 'reason')
    && $b9Fresh->practitioner_acceptance === 'pending';
echo "   Status Code: {$res9['code']}\n";
echo "   API Message: " . ($res9['data']['message'] ?? 'N/A') . "\n";
echo "   Booking Acceptance remains: {$b9Fresh->practitioner_acceptance}\n";
echo "   Result: " . ($pass9 ? "PASS [OK]" : "FAIL [X]") . "\n\n";
$results['Missing Rejection Reason'] = $pass9;

// Summary Table
echo "=================================================================\n";
echo "                       TEST SUMMARY                              \n";
echo "=================================================================\n";
$allPassed = true;
foreach ($results as $name => $passed) {
    echo sprintf("%-30s : %s\n", $name, $passed ? "PASSED [OK]" : "FAILED [X]");
    if (!$passed) $allPassed = false;
}
echo "=================================================================\n";
echo "OVERALL VERDICT: " . ($allPassed ? "ALL 9 TESTS PASSED SUCCESSFULLY!" : "SOME TESTS FAILED!") . "\n";
echo "=================================================================\n";

