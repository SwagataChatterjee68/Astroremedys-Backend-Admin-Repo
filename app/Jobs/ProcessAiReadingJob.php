<?php

namespace App\Jobs;

use App\Models\UserModel\AiReadingOrder;
use App\Models\WalletTransaction;
use App\Services\AiVisionService;
use App\Services\OneSignalService;
use App\Services\WalletBalanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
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

    /** Well above the longest normal run (AI requests plus PDF). */
    public const STUCK_AFTER_MINUTES = 5;
    public const MAX_RESTARTS = 2;

    /**
     * The job runs inside a web process after the response; a deploy, crash or memory limit can
     * end it without any error. Called when the customer looks at the order: starts it again,
     * and refunds the customer when that did not help either.
     */
    public static function recoverIfStuck(AiReadingOrder $order): void
    {
        $limit = now()->subMinutes(self::STUCK_AFTER_MINUTES);
        if ($order->status !== 'processing' || !$order->updated_at || $order->updated_at->gt($limit)) {
            return;
        }

        // Only one of several simultaneous requests may take over.
        $claimed = AiReadingOrder::whereKey($order->id)
            ->where('status', 'processing')
            ->where('updated_at', '<=', $limit)
            ->update(['updated_at' => now()]);
        if (!$claimed) {
            return;
        }

        $key = 'ai_reading_restarts:' . $order->id;
        $restarts = (int) Cache::get($key, 0);
        if ($restarts >= self::MAX_RESTARTS) {
            (new self($order->id))->handleFailureAndRefund($order, 'The report could not be created. Your amount has been refunded to your wallet.');
            $order->refresh();
            return;
        }

        Cache::put($key, $restarts + 1, now()->addDays(7));
        Log::warning("ProcessAiReadingJob: restarting stuck order #{$order->id}.");
        self::dispatch($order->id)->afterResponse();
    }

    public function handle(AiVisionService $visionService): void
    {
        ignore_user_abort(true);
        @set_time_limit($this->timeout);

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
            if (!empty($order->ai_response_json)) {
                // An earlier run stopped while creating the PDF: do not analyse (and pay for) it again.
                $analysis = $order->ai_response_json;
                $isValid = true;
            } elseif ($order->reading_type === 'face') {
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

            $order->update(['ai_response_json' => $analysis]);

            // 3. Photos for the PDF, reduced to the size they are printed at
            $rightHandBase64 = null;
            $leftHandBase64 = null;
            $faceBase64 = null;

            if ($order->reading_type === 'palm') {
                $rightHandBase64 = self::pdfPhoto($order->right_hand_image);
                $leftHandBase64 = self::pdfPhoto($order->left_hand_image);
            } else {
                $faceBase64 = self::pdfPhoto($order->face_image);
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
            ])->setPaper('a4', 'portrait')
                ->setOption('isFontSubsettingEnabled', true); // only the letters used, not 1 MB of fonts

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

    /** Data URL of a photo, small enough for a PDF that opens quickly on a phone. */
    private static function pdfPhoto(?string $path): ?string
    {
        $file = $path ? public_path($path) : '';
        if ($file === '' || !is_file($file)) {
            return null;
        }

        $contents = file_get_contents($file);
        $size = @getimagesize($file);
        $mime = $size['mime'] ?? (mime_content_type($file) ?: 'image/jpeg');

        // Decoding needs about 4 bytes per pixel; larger photos are embedded unchanged.
        if ($size && $size[0] * $size[1] <= 24000000 && function_exists('imagecreatefromstring')) {
            $image = @imagecreatefromstring($contents);
            if ($image !== false) {
                $scale = min(1, 1000 / max($size[0], $size[1]));
                $width = max(1, (int) round($size[0] * $scale));
                $height = max(1, (int) round($size[1] * $scale));
                $small = imagecreatetruecolor($width, $height);
                imagefill($small, 0, 0, imagecolorallocate($small, 255, 255, 255));
                imagecopyresampled($small, $image, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);
                imagedestroy($image);

                // Phones store the rotation separately; it would be lost here.
                $orientation = $mime === 'image/jpeg' && function_exists('exif_read_data')
                    ? (@exif_read_data($file)['Orientation'] ?? 1)
                    : 1;
                $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
                if ($angle !== 0) {
                    $small = imagerotate($small, $angle, 0);
                }

                ob_start();
                imagejpeg($small, null, 82);
                $contents = ob_get_clean();
                $mime = 'image/jpeg';
                imagedestroy($small);
            }
        }

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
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
                // The fixed reference makes a second refund of the same order impossible.
                $credit = WalletBalanceService::credit(
                    (int) $order->user_id,
                    (float) $order->amount,
                    'customer',
                    'refund',
                    'ai_reading',
                    (int) $order->id,
                    'AI Reading Refund #' . $order->id,
                    'ai_reading_refund_' . $order->id
                );

                if (empty($credit['duplicate'])) {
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

