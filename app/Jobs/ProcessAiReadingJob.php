<?php

namespace App\Jobs;

use App\Models\UserModel\AiReadingOrder;
use App\Models\UserModel\UserWallet;
use App\Models\WalletTransaction;
use App\Services\AiVisionService;
use App\Services\OneSignalService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessAiReadingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $orderId;
    public int $tries = 2;
    public int $timeout = 180;

    public function __construct(int $orderId)
    {
        $this->orderId = $orderId;
    }

    public function handle(AiVisionService $visionService): void
    {
        /** @var AiReadingOrder|null $order */
        $order = AiReadingOrder::with('user')->find($this->orderId);

        if (!$order) {
            Log::error("ProcessAiReadingJob: Order #{$this->orderId} not found.");
            return;
        }

        if ($order->status === 'completed') {
            Log::info("ProcessAiReadingJob: Order #{$this->orderId} already completed.");
            return;
        }

        $order->update(['status' => 'processing']);

        $user = $order->user;
        $userDetails = [
            'name'       => $user->name ?? 'Seeker',
            'gender'     => $user->gender ?? 'Not Specified',
            'birthDate'  => $user->birthDate ?? $user->dob ?? 'Not Provided',
            'birthPlace' => $user->birthPlace ?? 'Not Provided',
        ];

        try {
            // The photos may only exist in R2 (new container, or regeneration by an admin)
            foreach ([$order->face_image, $order->right_hand_image, $order->left_hand_image] as $photo) {
                \App\Helpers\MediaStorage::ensureLocal($photo);
            }

            // 1. Perform Multimodal Vision AI Analysis
            if ($order->reading_type === 'face') {
                $facePath = public_path($order->face_image);
                $analysis = $visionService->analyzeFace($facePath, $userDetails);
                $isValid = $analysis['is_valid_face'] ?? true;
            } else {
                $rightPath = public_path($order->right_hand_image);
                $leftPath = !empty($order->left_hand_image) ? public_path($order->left_hand_image) : null;
                $analysis = $visionService->analyzePalm($rightPath, $leftPath, $userDetails);
                $isValid = $analysis['is_valid_palm'] ?? true;
            }

            // 2. Handle Blurry / Invalid Image
            if (!$isValid) {
                $failureReason = $analysis['failure_reason'] ?? 'The uploaded photo was blurry or not clearly readable as a palm/face.';
                $this->handleFailureAndRefund($order, $failureReason);
                return;
            }

            // 3. Prepare Image Base64 Data URLs for DomPDF
            $rightHandBase64 = null;
            $leftHandBase64 = null;
            $faceBase64 = null;

            if ($order->reading_type === 'palm') {
                $rPath = public_path($order->right_hand_image);
                if (file_exists($rPath)) {
                    $mime = mime_content_type($rPath) ?: 'image/jpeg';
                    $rightHandBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($rPath));
                }
                if (!empty($order->left_hand_image)) {
                    $lPath = public_path($order->left_hand_image);
                    if (file_exists($lPath)) {
                        $mime = mime_content_type($lPath) ?: 'image/jpeg';
                        $leftHandBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($lPath));
                    }
                }
            } else {
                $fPath = public_path($order->face_image);
                if (file_exists($fPath)) {
                    $mime = mime_content_type($fPath) ?: 'image/jpeg';
                    $faceBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fPath));
                }
            }

            // 4. Generate PDF Report using Barryvdh DomPDF
            $reportsDir = public_path('storage/reports');
            if (!File::exists($reportsDir)) {
                File::makeDirectory($reportsDir, 0775, true, true);
            }

            $pdfFileName = 'ai_reading_report_' . $order->id . '_' . time() . '.pdf';
            $pdfFullPath = $reportsDir . '/' . $pdfFileName;

            $pdf = Pdf::loadView('reports.ai_palm_report_pdf', [
                'order'           => $order,
                'analysis'        => $analysis,
                'rightHandBase64' => $rightHandBase64,
                'leftHandBase64'  => $leftHandBase64,
                'faceBase64'      => $faceBase64,
            ])->setPaper('a4', 'portrait');

            $pdf->save($pdfFullPath);
            \App\Helpers\MediaStorage::persist($pdfFullPath);

            $pdfUrl = asset('public/storage/reports/' . $pdfFileName);
            // In case public symlink points to storage/reports
            if (!file_exists($pdfFullPath) && file_exists(storage_path('app/public/reports/' . $pdfFileName))) {
                $pdfUrl = asset('storage/reports/' . $pdfFileName);
            }

            // 5. Update Order Record
            $order->update([
                'status'           => 'completed',
                'ai_response_json' => $analysis,
                'pdf_url'          => $pdfUrl,
                'failure_reason'   => null,
            ]);

            // 6. Send OneSignal Push Notification
            $this->sendSuccessNotification($order);

        } catch (Throwable $e) {
            Log::error("ProcessAiReadingJob failed for order #{$this->orderId}: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            $this->handleFailureAndRefund($order, 'Technical error processing analysis. Amount has been refunded.');
        }
    }

    /**
     * Refund money back to user wallet upon failure
     */
    protected function handleFailureAndRefund(AiReadingOrder $order, string $reason): void
    {
        DB::beginTransaction();
        try {
            $order->update([
                'status'         => 'failed',
                'failure_reason' => $reason,
            ]);

            if ($order->amount > 0) {
                // Refund wallet
                $wallet = UserWallet::firstOrCreate(
                    ['userId' => $order->user_id],
                    ['amount' => 0]
                );
                $wallet->amount += $order->amount;
                $wallet->save();

                // Record transaction
                WalletTransaction::create([
                    'userId'          => $order->user_id,
                    'amount'          => $order->amount,
                    'isCredit'        => 1,
                    'transactionType' => 'AI Reading Refund',
                    'transactionId'   => 'RF-' . time() . '-' . rand(1000, 9999),
                    'orderId'         => $order->id,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }

            DB::commit();

            // Send failure notification
            $this->sendFailureNotification($order, $reason);

        } catch (Throwable $e) {
            DB::rollBack();
            Log::error("handleFailureAndRefund error for order #{$order->id}: " . $e->getMessage());
        }
    }

    protected function sendSuccessNotification(AiReadingOrder $order): void
    {
        try {
            $typeText = $order->reading_type === 'face' ? 'Face Reading' : 'Palm Reading';
            $title = "✨ Your {$typeText} Report is Ready!";
            $body = "Tap here to view your complete Vedic life and destiny analysis.";

            $userId = (string) $order->user_id;
            $oneSignal = new OneSignalService();
            $data = [
                'type'     => 'ai_reading_report',
                'order_id' => $order->id,
                'pdf_url'  => $order->pdf_url,
            ];

            // Send notification by external user ID
            if (method_exists($oneSignal, 'sendNotificationToUser')) {
                $oneSignal->sendNotificationToUser($userId, $title, $body, $data);
            }
        } catch (Throwable $e) {
            Log::warning("sendSuccessNotification failed: " . $e->getMessage());
        }
    }

    protected function sendFailureNotification(AiReadingOrder $order, string $reason): void
    {
        try {
            $title = "⚠️ Reading Could Not Be Completed";
            $body = "The uploaded photo was unclear. Your amount of ₹{$order->amount} has been refunded to your wallet.";

            $userId = (string) $order->user_id;
            $oneSignal = new OneSignalService();
            $data = [
                'type'     => 'ai_reading_failed',
                'order_id' => $order->id,
            ];

            if (method_exists($oneSignal, 'sendNotificationToUser')) {
                $oneSignal->sendNotificationToUser($userId, $title, $body, $data);
            }
        } catch (Throwable $e) {
            Log::warning("sendFailureNotification failed: " . $e->getMessage());
        }
    }
}

