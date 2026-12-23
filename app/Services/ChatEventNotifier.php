<?php

namespace App\Services;

use App\Models\UserModel\ChatRequest;
use App\Services\FCMService;
use Illuminate\Support\Facades\Log;

/**
 * Dispatches chat lifecycle FCM notifications (new request, accepted, rejected)
 * using the existing production Firebase project and FCMService.
 */
class ChatEventNotifier
{
    /** Test seam: callable($devices, array $notification): void */
    public static $sender = null;

    public static function notifyAstrologerNewRequest(
        $devices,
        ChatRequest $chatRequest,
        string $conversationId,
        string $customerName,
        string $customerProfile,
        $astroUserId
    ): void {
        if (collect($devices)->isEmpty()) {
            return;
        }

        $body = [
            'notification_type' => 8,
            'notificationType' => 8,
            'request_type' => 'chat',
            'requestType' => 'chat',
            'request_id' => (int) $chatRequest->id,
            'requestId' => (int) $chatRequest->id,
            'chatRequestId' => (int) $chatRequest->id,
            'conversation_id' => $conversationId,
            'chatSessionId' => $conversationId,
            'firebaseChatId' => $conversationId,
            'customer_id' => (int) $chatRequest->userId,
            'customerId' => (int) $chatRequest->userId,
            'userId' => (int) $chatRequest->userId,
            'astrologer_id' => (int) $chatRequest->astrologerId,
            'astrologerId' => (int) $chatRequest->astrologerId,
            'astroUserId' => (int) $astroUserId,
            'chatId' => (int) $chatRequest->id,
            'userName' => $customerName,
            'profile' => $customerProfile,
            'chat_duration' => $chatRequest->chat_duration,
            'description' => "{$customerName} wants to chat with you.",
            'icon' => asset('public/notification-icon/chat.png'),
            'sound' => 'app_sound',
        ];

        self::dispatch($devices, [
            'title' => 'New Chat Request',
            'description' => "{$customerName} wants to chat with you.",
            'body' => $body,
        ]);
    }

    public static function notifyCustomerAccepted(
        $devices,
        ChatRequest $chatRequest,
        string $conversationId,
        string $astroName,
        string $astroProfile,
        $astroCharge,
        $walletAmount,
        string $astroFcmToken = '',
        string $astroSubId = ''
    ): void {
        if (collect($devices)->isEmpty()) {
            return;
        }

        self::dispatch($devices, [
            'title' => 'Congrats, your chat request accepted by ' . $astroName,
            'body' => [
                'notification_type' => 3,
                'notificationType' => 3,
                'request_type' => 'chat',
                'requestType' => 'chat',
                'request_id' => (int) $chatRequest->id,
                'requestId' => (int) $chatRequest->id,
                'chatRequestId' => (int) $chatRequest->id,
                'conversation_id' => $conversationId,
                'chatSessionId' => $conversationId,
                'firebaseChatId' => $conversationId,
                'chatId' => $conversationId,
                'customer_id' => (int) $chatRequest->userId,
                'customerId' => (int) $chatRequest->userId,
                'astrologer_id' => (int) $chatRequest->astrologerId,
                'astrologerId' => (int) $chatRequest->astrologerId,
                'astrologerName' => $astroName,
                'chatStatus' => 'Accepted',
                'chat_duration' => $chatRequest->chat_duration,
                'profile' => $astroProfile,
                'token' => $chatRequest->token,
                'channelName' => $chatRequest->channelName,
                'receiverId' => $chatRequest->receiverId,
                'senderId' => $chatRequest->senderId,
                'description' => 'Your chat request has been accepted! Get ready to connect and engage in meaningful conversation',
                'charge' => $astroCharge,
                'walletamount' => $walletAmount,
                'fcmToken' => $astroFcmToken,
                'subscription_id' => $astroSubId,
                'icon' => 'public/notification-icon/chat.png',
            ],
            'priority' => 'custom',
        ]);
    }

    public static function notifyCustomerRejected(
        $devices,
        ChatRequest $chatRequest,
        string $conversationId,
        string $astroName
    ): void {
        if (collect($devices)->isEmpty()) {
            return;
        }

        $description = 'Sorry, your chat request was not accepted this time. Please try again later or explore other Experts.';
        self::dispatch($devices, [
            'title' => 'Chat missed with ' . $astroName,
            'description' => $description,
            'body' => [
                'notification_type' => 8,
                'notificationType' => 8,
                'request_type' => 'chat',
                'requestType' => 'chat',
                'request_id' => (int) $chatRequest->id,
                'requestId' => (int) $chatRequest->id,
                'chatRequestId' => (int) $chatRequest->id,
                'conversation_id' => $conversationId,
                'chatSessionId' => $conversationId,
                'customer_id' => (int) $chatRequest->userId,
                'customerId' => (int) $chatRequest->userId,
                'astrologer_id' => (int) $chatRequest->astrologerId,
                'astrologerId' => (int) $chatRequest->astrologerId,
                'astrologerName' => $astroName,
                'chatStatus' => 'Rejected',
                'description' => $description,
                'icon' => 'public/notification-icon/chat.png',
            ],
        ]);
    }

    private static function dispatch($devices, array $notification): void
    {
        try {
            if (self::$sender) {
                call_user_func(self::$sender, $devices, $notification);
                return;
            }
            FCMService::send($devices, $notification);
        } catch (\Throwable $e) {
            Log::warning('ChatEventNotifier dispatch failed', [
                'title' => $notification['title'] ?? null,
                'error' => class_basename($e),
            ]);
        }
    }
}

