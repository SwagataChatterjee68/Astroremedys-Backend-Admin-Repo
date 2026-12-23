<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FCMService
{
    private const TOKEN_URI = 'https://oauth2.googleapis.com/token';
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    // Legacy location; same service account. Used only if the primary file is missing/unreadable.
    private const LEGACY_CREDENTIALS = 'app/firebase.json';

    /**
     * Send a notification to every FCM token in $userDeviceDetail.
     * Returns one decoded FCM response per token (null when the request itself failed).
     */
    public static function send($userDeviceDetail, $notification)
    {
        $fcmService = new self();
        $responses = [];

        $serviceAccount = $fcmService->loadServiceAccount();
        if (!$serviceAccount) {
            return $responses;
        }

        $projectId = config('services.firebase.fcm_project_id') ?: $serviceAccount['project_id'];
        if ($projectId !== $serviceAccount['project_id']) {
            Log::error('FCM: FIREBASE_PROJECT_ID does not match the service account project_id; notifications not sent.', [
                'configured_project' => $projectId,
                'service_account_project' => $serviceAccount['project_id'],
            ]);
            return $responses;
        }

        $accessToken = $fcmService->getAccessToken($serviceAccount);
        if (!$accessToken) {
            return $responses;
        }

        $endpoint = 'https://fcm.googleapis.com/v1/projects/' . $projectId . '/messages:send';
        $channelId = \App\Models\AdminModel\SystemFlag::where('name', 'OneSignalAndroidChannelId')->value('value') ?? 'high_importance_channel';
        $notificationType = isset($notification['body']['notificationType']) ? (string) $notification['body']['notificationType'] : null;

        foreach (collect($userDeviceDetail)
            ->filter(fn ($device) => (int) data_get($device, 'isActive', 1) === 1)
            ->pluck('fcmToken')
            ->filter(fn ($token) => is_string($token) && trim($token) !== '')
            ->unique()
            ->all() as $token) {
            if (!is_string($token) || trim($token) === '') {
                continue;
            }

            $payload = self::buildMessage($token, $notification, $channelId);

            [$status, $body, $curlError] = $fcmService->postJson($endpoint, $payload, $accessToken);
            $decoded = is_string($body) ? json_decode($body, true) : null;
            $responses[] = $decoded;

            if ($curlError !== null) {
                Log::error('FCM: send request failed', [
                    'token_ref' => self::tokenRef($token),
                    'error' => $curlError,
                ]);
                continue;
            }

            if ($status >= 200 && $status < 300) {
                continue;
            }

            $errorCode = self::extractErrorCode($decoded);
            Log::warning('FCM: send rejected', [
                'token_ref' => self::tokenRef($token),
                'http_status' => $status,
                'error_code' => $errorCode,
                'error_message' => mb_substr((string) ($decoded['error']['message'] ?? ''), 0, 200),
                'notification_type' => $notificationType,
            ]);

            if ($errorCode === 'UNREGISTERED') {
                self::deactivateToken($token);
            }
        }

        return $responses;
    }

    /**
     * Send ONE FCM HTTP v1 message to a topic (Firebase fans it out to every subscribed app instance).
     * Same service account, project check, OAuth token and payload format as send(); additive only.
     * Returns ['ok' => bool, 'message_id' => ?string, 'http_status' => ?int, 'error_code' => ?string].
     */
    public static function sendToTopic(string $topic, array $notification): array
    {
        $result = ['ok' => false, 'message_id' => null, 'http_status' => null, 'error_code' => null, 'error_message' => null];
        if (!preg_match('/^[a-zA-Z0-9\-_.~%]{1,900}$/', $topic)) {
            $result['error_code'] = 'INVALID_TOPIC';
            return $result;
        }

        $fcmService = new self();
        $serviceAccount = $fcmService->loadServiceAccount();
        if (!$serviceAccount) {
            $result['error_code'] = 'CREDENTIALS_UNAVAILABLE';
            return $result;
        }
        $projectId = config('services.firebase.fcm_project_id') ?: $serviceAccount['project_id'];
        if ($projectId !== $serviceAccount['project_id']) {
            Log::error('FCM: FIREBASE_PROJECT_ID does not match the service account project_id; topic message not sent.', [
                'configured_project' => $projectId,
                'service_account_project' => $serviceAccount['project_id'],
            ]);
            $result['error_code'] = 'PROJECT_MISMATCH';
            return $result;
        }
        $accessToken = $fcmService->getAccessToken($serviceAccount);
        if (!$accessToken) {
            $result['error_code'] = 'OAUTH_FAILED';
            return $result;
        }

        $channelId = \App\Models\AdminModel\SystemFlag::where('name', 'OneSignalAndroidChannelId')->value('value') ?? 'high_importance_channel';
        $payload = self::buildTopicMessage($topic, $notification, $channelId);
        $endpoint = 'https://fcm.googleapis.com/v1/projects/' . $projectId . '/messages:send';
        [$status, $body, $curlError] = $fcmService->postJson($endpoint, $payload, $accessToken);
        $decoded = is_string($body) ? json_decode($body, true) : null;
        $result['http_status'] = $status ?: null;

        if ($curlError !== null) {
            Log::error('FCM: topic send request failed', ['topic' => $topic, 'error' => $curlError]);
            $result['error_code'] = 'NETWORK';
            $result['error_message'] = mb_substr((string) $curlError, 0, 200);
            return $result;
        }
        if ($status >= 200 && $status < 300) {
            $result['ok'] = true;
            $result['message_id'] = $decoded['name'] ?? null;
            return $result;
        }
        $result['error_code'] = self::extractErrorCode($decoded) ?? 'HTTP_' . $status;
        $result['error_message'] = mb_substr((string) ($decoded['error']['message'] ?? ''), 0, 200);
        Log::warning('FCM: topic send rejected', [
            'topic' => $topic,
            'http_status' => $status,
            'error_code' => $result['error_code'],
            'error_message' => $result['error_message'],
            'notification_type' => isset($notification['body']['notificationType']) ? (string) $notification['body']['notificationType'] : null,
        ]);
        return $result;
    }

    /** Topic variant of buildMessage(): identical message, addressed to a topic instead of a token. */
    public static function buildTopicMessage(string $topic, array $notification, ?string $channelId): array
    {
        $message = self::buildMessage('', $notification, $channelId);
        unset($message['message']['token']);
        $message['message'] = ['topic' => $topic] + $message['message'];
        return $message;
    }

    /**
     * FCM v1 message for one token (high priority, app_sound). data.body is always a JSON string.
     * An optional top-level $notification['description'] overrides data.description only
     * (existing callers do not pass it, so their payload is unchanged).
     */
    public static function buildMessage(string $token, array $notification, ?string $channelId): array
    {
        // Optional data-only message (no visible notification block), e.g. a full-screen incoming call.
        // Only used when a caller passes 'data_only' => true; every other message is built exactly as before.
        if (!empty($notification['data_only'])) {
            $message = [
                'message' => [
                    'token' => $token,
                    'data' => [
                        'title' => $notification['title'],
                        'description' => $notification['description'] ?? ($notification['body']['description'] ?? ''),
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                        'body' => json_encode($notification['body']),
                    ],
                    'android' => ['priority' => 'high'],
                    // iOS: background (silent) push; a ringing call screen on iOS needs a VoIP/PushKit push (app side).
                    'apns' => [
                        'headers' => ['apns-priority' => '5', 'apns-push-type' => 'background'],
                        'payload' => ['aps' => ['content-available' => 1]],
                    ],
                ],
            ];
            if (!empty($notification['ttl_seconds'])) {
                $message['message']['android']['ttl'] = ((int) $notification['ttl_seconds']) . 's';
            }
            return $message;
        }

        return [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $notification['title'],
                    'body' => $notification['body']['description'] ?? '',
                ],
                'data' => [
                    'title' => $notification['title'],
                    'description' => $notification['description'] ?? ($notification['body']['description'] ?? ''),
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    'body' => json_encode($notification['body']),
                ],
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'sound' => $notification['android_sound'] ?? 'app_sound',
                        // Optional per-notification channel (e.g. puja_booking_channel); others keep the default.
                        'channel_id' => $notification['android_channel_id'] ?? $channelId,
                    ],
                ],
                'apns' => [
                    'payload' => [
                        'aps' => [
                            'sound' => $notification['apns_sound'] ?? 'app_sound.wav',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Load the service account JSON: primary file (config services.firebase.fcm_credentials),
     * falling back to the legacy storage/app/firebase.json with a warning.
     */
    private function loadServiceAccount(): ?array
    {
        if ($fromEnv = FirebaseCredentials::fromConfig()) {
            return $fromEnv;
        }

        $candidates = [
            config('services.firebase.fcm_credentials') ?: storage_path('firebase-service-account.json'),
            storage_path(self::LEGACY_CREDENTIALS),
        ];

        foreach ($candidates as $i => $path) {
            if (!is_file($path)) {
                Log::warning('FCM: service account file not found', ['path' => $path]);
                continue;
            }
            if (!is_readable($path)) {
                Log::warning('FCM: service account file not readable by PHP process', ['path' => $path]);
                continue;
            }

            $sa = json_decode((string) file_get_contents($path), true);
            if (!is_array($sa) || empty($sa['client_email']) || empty($sa['private_key']) || empty($sa['project_id'])) {
                Log::error('FCM: service account file is invalid or incomplete', ['path' => $path]);
                continue;
            }

            if ($i > 0) {
                Log::warning('FCM: using legacy service account file; primary credential file unavailable', ['path' => $path]);
            }

            return $sa;
        }

        Log::error('FCM: no usable Firebase service account credentials; notifications not sent');
        return null;
    }

    private function getAccessToken(array $serviceAccount): ?string
    {
        $assertion = $this->generateJwtAssertion($serviceAccount);
        if ($assertion === null) {
            return null;
        }

        $ch = curl_init(self::TOKEN_URI);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $response = curl_exec($ch);
        $curlError = $response === false ? curl_error($ch) : null;
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlError !== null) {
            Log::error('FCM: OAuth token request failed', ['error' => $curlError]);
            return null;
        }

        $result = json_decode((string) $response, true);
        if (!is_array($result) || empty($result['access_token'])) {
            // Only Google's error code/description are logged; never the assertion or token.
            Log::error('FCM: OAuth token request rejected', [
                'http_status' => $status,
                'error' => $result['error'] ?? null,
                'error_description' => $result['error_description'] ?? null,
                'client_email' => $serviceAccount['client_email'],
            ]);
            return null;
        }

        return $result['access_token'];
    }

    private function generateJwtAssertion(array $sa): ?string
    {
        $now = time();

        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claims = [
            'iss' => $sa['client_email'],
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URI,
            'iat' => $now,
            'exp' => $now + 3600,
        ];

        $signatureInput = $this->base64UrlEncode(json_encode($header)) . '.' . $this->base64UrlEncode(json_encode($claims));

        $signature = '';
        if (!openssl_sign($signatureInput, $signature, $sa['private_key'], OPENSSL_ALGO_SHA256)) {
            Log::error('FCM: unable to sign JWT with service account private key', ['client_email' => $sa['client_email']]);
            return null;
        }

        return $signatureInput . '.' . $this->base64UrlEncode($signature);
    }

    /** @return array{0:int,1:string|false,2:?string} [http status, body, curl error] */
    private function postJson(string $url, array $payload, string $accessToken): array
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $body = curl_exec($ch);
        $curlError = $body === false ? curl_error($ch) : null;
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [$status, $body, $curlError];
    }

    private static function extractErrorCode(?array $decoded): ?string
    {
        foreach ($decoded['error']['details'] ?? [] as $detail) {
            if (!empty($detail['errorCode'])) {
                return $detail['errorCode'];
            }
        }
        return $decoded['error']['status'] ?? null;
    }

    /**
     * Mark rows holding a token that FCM confirmed as UNREGISTERED inactive.
     * Rows are not deleted; UserDeviceDetail re-activates a row when a fresh token is saved.
     */
    private static function deactivateToken(string $token): void
    {
        try {
            $affected = DB::table('user_device_details')
                ->where('fcmToken', $token)
                ->where('isActive', 1)
                ->update(['isActive' => 0]);

            if ($affected > 0) {
                Log::info('FCM: marked unregistered device token inactive', [
                    'token_ref' => self::tokenRef($token),
                    'rows' => $affected,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('FCM: failed to mark device token inactive', [
                'token_ref' => self::tokenRef($token),
                'error' => $e->getMessage(),
            ]);
        }
    }

    /** Non-reversible short reference for log correlation; never the token itself. */
    private static function tokenRef(string $token): string
    {
        return 'sha256:' . substr(hash('sha256', $token), 0, 12);
    }

    private function base64UrlEncode($input)
    {
        return rtrim(strtr(base64_encode($input), '+/', '-_'), '=');
    }
}
