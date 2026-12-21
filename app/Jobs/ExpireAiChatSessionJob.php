<?php

namespace App\Jobs;

use App\Services\AiChatBillingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Delayed automatic termination job for an Astro AI Chat session.
 * Verifies exact session_id and session_version so an old job or retry
 * can never terminate a newer session or double-deduct the wallet.
 */
class ExpireAiChatSessionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public int $userId,
        public int $astrologerId,
        public string $sessionId,
        public string $sessionVersion
    ) {
    }

    public function handle(): void
    {
        AiChatBillingService::terminateOnExpiry(
            $this->userId,
            $this->astrologerId,
            $this->sessionId,
            $this->sessionVersion
        );
    }
}

