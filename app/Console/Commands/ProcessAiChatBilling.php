<?php

namespace App\Console\Commands;

use App\Services\AiChatBillingService;
use Illuminate\Console\Command;

/**
 * Scheduler fallback that terminates any expired/exhausted Astro AI Chat sessions
 * even if the customer closed the app or the queue worker was unavailable.
 */
class ProcessAiChatBilling extends Command
{
    protected $signature = 'ai-chat:process-billing';
    protected $description = 'Terminate and bill expired Astro AI Chat sessions';

    public function handle(): int
    {
        $terminated = AiChatBillingService::sweepExpiredSessions();
        if ($terminated > 0) {
            $this->info("Finalized {$terminated} expired AI chat session(s).");
        }
        return self::SUCCESS;
    }
}

