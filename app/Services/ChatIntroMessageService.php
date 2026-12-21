<?php

namespace App\Services;

use App\Models\Chat;
use App\Models\UserModel\ChatRequest;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Persists the automated customer introductory intake message into `chats` (and optionally
 * mirrors it to Firestore / real-time subscribers) when a chat conversation is initialized.
 */
class ChatIntroMessageService
{
    /** Test seam: callable(string $conversationId, Chat $chat, ChatRequest $request): void */
    public static $realtimePublisher = null;

    public static function hasConversationColumns(): bool
    {
        return Schema::hasTable('chats')
            && Schema::hasColumn('chats', 'conversation_id')
            && Schema::hasColumn('chats', 'chat_request_id')
            && Schema::hasColumn('chats', 'intro_key');
    }

    public static function conversationIdFor(ChatRequest $chatRequest): string
    {
        if (!empty($chatRequest->chatId)) {
            return (string) $chatRequest->chatId;
        }
        $astroUserId = DB::table('astrologers')
            ->where('id', $chatRequest->astrologerId)
            ->value('userId');

        return 'chat_' . $chatRequest->userId . '_' . ($astroUserId ?: $chatRequest->astrologerId);
    }

    /**
     * Persist intake details against the conversation (if provided on the request) and
     * idempotently create the introductory chat message in `chats`.
     */
    public static function ensureIntroMessage(ChatRequest $chatRequest, array $intakeInput = []): ?Chat
    {
        $conversationId = self::conversationIdFor($chatRequest);
        if (empty($chatRequest->chatId)) {
            $chatRequest->chatId = $conversationId;
            $chatRequest->save();
        }

        self::syncIntakeConversation($chatRequest, $conversationId, $intakeInput);

        $introKey = 'chat_intro_' . $chatRequest->id;
        $hasCols = self::hasConversationColumns();

        if ($hasCols) {
            $existing = Chat::where('intro_key', $introKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        $intake = self::resolveIntake($chatRequest, $intakeInput);
        $user = DB::table('users')->where('id', $chatRequest->userId)->first();
        $astroName = (string) (DB::table('astrologers')->where('id', $chatRequest->astrologerId)->value('name') ?? 'Astrologer');
        $customerName = trim((string) ($intake->name ?? $user->name ?? 'Customer')) ?: 'Customer';

        $messageText = self::formatIntroMessage($astroName, $customerName, $intake, $user);

        try {
            $chat = DB::transaction(function () use ($chatRequest, $conversationId, $introKey, $customerName, $messageText, $hasCols) {
                if ($hasCols) {
                    $existing = Chat::where('intro_key', $introKey)->lockForUpdate()->first();
                    if ($existing) {
                        return $existing;
                    }
                }

                $attrs = [
                    'senderId' => (string) $chatRequest->userId,
                    'senderName' => $customerName,
                    'receiverId' => (int) $chatRequest->astrologerId,
                    'message' => $messageText,
                    'type' => Chat::TYPE_USER,
                ];

                if ($hasCols) {
                    $attrs['conversation_id'] = $conversationId;
                    $attrs['chat_request_id'] = (int) $chatRequest->id;
                    $attrs['is_intro'] = true;
                    $attrs['intro_key'] = $introKey;
                }

                return Chat::create($attrs);
            });
        } catch (QueryException $e) {
            // Concurrent insert hit unique intro_key: return the existing row idempotently
            if ($hasCols) {
                $existing = Chat::where('intro_key', $introKey)->first();
                if ($existing) {
                    return $existing;
                }
            }
            Log::warning('ChatIntroMessageService: failed to create intro message', [
                'chatRequestId' => $chatRequest->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }

        self::publishRealtime($conversationId, $chat, $chatRequest);

        return $chat;
    }

    private static function syncIntakeConversation(ChatRequest $chatRequest, string $conversationId, array $intakeInput): void
    {
        if (!Schema::hasTable('intakeform')) {
            return;
        }

        $hasIntakeConvCols = Schema::hasColumn('intakeform', 'conversation_id')
            && Schema::hasColumn('intakeform', 'chat_request_id');

        if (!$hasIntakeConvCols) {
            return;
        }

        $hasInputFields = !empty($intakeInput['name'])
            || !empty($intakeInput['birthDate'])
            || !empty($intakeInput['topicOfConcern']);

        if ($hasInputFields) {
            $existing = DB::table('intakeform')->where('userId', $chatRequest->userId)->latest('id')->first();
            $payload = [
                'name' => $intakeInput['name'] ?? ($existing->name ?? 'Customer'),
                'phoneNumber' => $intakeInput['phoneNumber'] ?? ($existing->phoneNumber ?? ''),
                'countryCode' => $intakeInput['countryCode'] ?? ($existing->countryCode ?? '+91'),
                'gender' => $intakeInput['gender'] ?? ($existing->gender ?? null),
                'birthDate' => $intakeInput['birthDate'] ?? ($existing->birthDate ?? null),
                'birthTime' => $intakeInput['birthTime'] ?? ($existing->birthTime ?? null),
                'birthPlace' => $intakeInput['birthPlace'] ?? ($existing->birthPlace ?? ''),
                'maritalStatus' => $intakeInput['maritalStatus'] ?? ($existing->maritalStatus ?? null),
                'topicOfConcern' => $intakeInput['topicOfConcern'] ?? ($existing->topicOfConcern ?? null),
                'partnerName' => $intakeInput['partnerName'] ?? ($existing->partnerName ?? null),
                'partnerBirthDate' => $intakeInput['partnerBirthDate'] ?? ($existing->partnerBirthDate ?? null),
                'partnerBirthTime' => $intakeInput['partnerBirthTime'] ?? ($existing->partnerBirthTime ?? null),
                'partnerBirthPlace' => $intakeInput['partnerBirthPlace'] ?? ($existing->partnerBirthPlace ?? null),
                'conversation_id' => $conversationId,
                'chat_request_id' => (int) $chatRequest->id,
                'updated_at' => now(),
            ];
            if ($existing) {
                DB::table('intakeform')->where('id', $existing->id)->update($payload);
            } else {
                $payload['userId'] = $chatRequest->userId;
                $payload['created_at'] = now();
                DB::table('intakeform')->insert($payload);
            }
            return;
        }

        $latest = DB::table('intakeform')->where('userId', $chatRequest->userId)->latest('id')->first();
        if ($latest) {
            DB::table('intakeform')->where('id', $latest->id)->update([
                'conversation_id' => $conversationId,
                'chat_request_id' => (int) $chatRequest->id,
                'updated_at' => now(),
            ]);
        }
    }

    private static function resolveIntake(ChatRequest $chatRequest, array $intakeInput): ?object
    {
        if (!empty($intakeInput['name']) || !empty($intakeInput['birthDate']) || !empty($intakeInput['topicOfConcern'])) {
            return (object) $intakeInput;
        }

        if (Schema::hasTable('intakeform')) {
            if (Schema::hasColumn('intakeform', 'chat_request_id')) {
                $byReq = DB::table('intakeform')->where('chat_request_id', $chatRequest->id)->latest('id')->first();
                if ($byReq) {
                    return $byReq;
                }
            }
            $byUser = DB::table('intakeform')->where('userId', $chatRequest->userId)->latest('id')->first();
            if ($byUser) {
                return $byUser;
            }
        }

        return null;
    }

    public static function formatIntroMessage(string $astroName, string $customerName, ?object $intake, ?object $user): string
    {
        $gender = trim((string) ($intake->gender ?? $user->gender ?? '')) ?: 'N/A';
        $dobRaw = $intake->birthDate ?? $user->birthDate ?? null;
        $dob = 'N/A';
        if (!empty($dobRaw)) {
            try {
                $dob = Carbon::parse($dobRaw)->format('d M Y');
            } catch (\Throwable $e) {
                $dob = (string) $dobRaw;
            }
        }

        $tobRaw = $intake->birthTime ?? $user->birthTime ?? null;
        $tob = 'N/A';
        if (!empty($tobRaw)) {
            try {
                $tob = Carbon::parse($tobRaw)->format('h:i a');
            } catch (\Throwable $e) {
                $tob = (string) $tobRaw;
            }
        }

        $pob = trim((string) ($intake->birthPlace ?? $user->birthPlace ?? '')) ?: 'N/A';
        $marital = trim((string) ($intake->maritalStatus ?? '')) ?: 'N/A';
        $topic = trim((string) ($intake->topicOfConcern ?? '')) ?: 'General Consultation';

        $lines = [
            "Hi {$astroName},",
            '',
            'Below are my details:',
            "Name: {$customerName}",
            "Gender: {$gender}",
            "DOB: {$dob}",
            "TOB: {$tob}",
            "POB: {$pob}",
            "Marital Status: {$marital}",
            "Topic of Concern: {$topic}",
        ];

        $partnerName = trim((string) ($intake->partnerName ?? ''));
        $partnerDob = trim((string) ($intake->partnerBirthDate ?? ''));
        $partnerTob = trim((string) ($intake->partnerBirthTime ?? ''));
        $partnerPob = trim((string) ($intake->partnerBirthPlace ?? ''));

        if ($partnerName !== '' || $partnerDob !== '' || $partnerTob !== '' || $partnerPob !== '') {
            $lines[] = '';
            $lines[] = 'Partner Details:';
            if ($partnerName !== '') {
                $lines[] = "Partner Name: {$partnerName}";
            }
            if ($partnerDob !== '') {
                $lines[] = "Partner DOB: {$partnerDob}";
            }
            if ($partnerTob !== '') {
                $lines[] = "Partner TOB: {$partnerTob}";
            }
            if ($partnerPob !== '') {
                $lines[] = "Partner POB: {$partnerPob}";
            }
        }

        $lines[] = '';
        $lines[] = 'This is an automated message with customer intake details.';

        return implode("\n", $lines);
    }

    private static function publishRealtime(string $conversationId, Chat $chat, ChatRequest $chatRequest): void
    {
        try {
            if (self::$realtimePublisher) {
                call_user_func(self::$realtimePublisher, $conversationId, $chat, $chatRequest);
                return;
            }

            $firebaseProjectId = DB::table('systemflag')->where('name', 'firebaseprojectId')->value('value')
                ?: config('services.firebase.fcm_project_id');
            if (empty($firebaseProjectId)) {
                return;
            }

            $endpoint = "https://firestore.googleapis.com/v1/projects/{$firebaseProjectId}/databases/(default)/documents/chats/{$conversationId}/messages";
            $client = new Client(['timeout' => 3, 'connect_timeout' => 2]);
            $client->post($endpoint . '?documentId=intro_' . $chatRequest->id, [
                'json' => [
                    'fields' => [
                        'id' => ['integerValue' => (string) $chat->id],
                        'conversationId' => ['stringValue' => $conversationId],
                        'userId1' => ['stringValue' => (string) $chat->senderId],
                        'userId2' => ['stringValue' => (string) $chat->receiverId],
                        'message' => ['stringValue' => (string) $chat->message],
                        'type' => ['integerValue' => (string) $chat->type],
                        'isIntro' => ['booleanValue' => true],
                        'createdAt' => ['timestampValue' => Carbon::now()->toIso8601String()],
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            Log::warning('ChatIntroMessageService: realtime publish skipped/failed', [
                'chatRequestId' => $chatRequest->id,
                'conversationId' => $conversationId,
                'error' => class_basename($e),
            ]);
        }
    }
}

