<?php

namespace App\Services;

class ApiOpenAIService
{
    public function __construct(protected ?AiChatService $aiChatService = null)
    {
        $this->aiChatService ??= app(AiChatService::class);
    }

    public function askChatGPTWithMeta(string $message, $astrologerId, $user = null, $customContext = null): array
    {
        return $this->aiChatService->ask($message, $astrologerId, $user, $customContext);
    }

    public function askChatGPTMasterWithMeta(string $message, $user = null, $astrologerId = null, $customContext = null): array
    {
        return $this->aiChatService->ask($message, $astrologerId ?: 41, $user, $customContext);
    }

    public function askChatGPT(string $message, $astrologerId, $user = null, $customContext = null): string
    {
        $res = $this->askChatGPTWithMeta($message, $astrologerId, $user, $customContext);
        if (!$res['ok'] || empty($res['text'])) {
            throw new \RuntimeException($res['error_message'] ?? 'AI chat provider unavailable.');
        }
        return (string) $res['text'];
    }

    public function askChatGPTMaster(string $message, $user = null, $astrologerId = null, $customContext = null): string
    {
        $res = $this->askChatGPTMasterWithMeta($message, $user, $astrologerId, $customContext);
        if (!$res['ok'] || empty($res['text'])) {
            throw new \RuntimeException($res['error_message'] ?? 'AI chat provider unavailable.');
        }
        return (string) $res['text'];
    }

    public function resolveUserBirthData($user, $customContext = null): array
    {
        return $this->aiChatService->resolveUserBirthData($user, $customContext);
    }
}
