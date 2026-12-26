<?php

namespace App\Services;

use App\Support\OtpStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Phase 2A OTP service: per-phone send limits, SMS delivery, purpose-bound storage (OtpStore)
 * and single-use otp_tokens. Never logs OTPs, tokens or phone numbers.
 */
class OtpService
{
    public const SMS_URL = 'https://www.fast2sms.com/dev/bulkV2';

    /** Generate a 6-digit OTP (or predefined test OTP for fixed test accounts). */
    public static function generate(?string $phone = null, ?string $purpose = null): string
    {
        if ($phone !== null && self::isTestAccount($phone, $purpose)) {
            return (string) config('otp.test_accounts.test_otp', '123456');
        }
        return (string) random_int(100000, 999999);
    }

    public static function isTestAccount(?string $phone, ?string $purpose = null): bool
    {
        $phone10 = OtpStore::phone10($phone);
        if ($phone10 === null) {
            return false;
        }

        $customerTest = OtpStore::phone10((string) config('otp.test_accounts.customer', ''));
        $astroTest = OtpStore::phone10((string) config('otp.test_accounts.astrologer', ''));

        if ($customerTest !== null && $phone10 === $customerTest) {
            return $purpose === null || in_array($purpose, ['customer_login', 'web_login', 'web_signup'], true);
        }

        if ($astroTest !== null && $phone10 === $astroTest) {
            return $purpose === null || in_array($purpose, ['astrologer_login', 'astrologer_register'], true);
        }

        return false;
    }

    /**
     * Per-phone send limits: 1 per 30 s, 5 per hour, 10 per day (config otp.send_limits).
     * Counts every attempt. Returns null when allowed, otherwise a user-facing message.
     */
    public static function hitSendLimit(?string $phone): ?string
    {
        if (self::isTestAccount($phone)) {
            return null;
        }
        if (!config('otp.send_limits_enabled', true)) {
            return null;
        }
        $phone10 = OtpStore::phone10($phone);
        if ($phone10 === null) {
            return null;
        }
        $limits = config('otp.send_limits');

        if (!Cache::add('otp:rl:gap:' . $phone10, 1, (int) $limits['min_interval_seconds'])) {
            return 'Please wait ' . (int) $limits['min_interval_seconds'] . ' seconds before requesting another OTP.';
        }
        foreach (['hour' => [3600, (int) $limits['per_hour']], 'day' => [86400, (int) $limits['per_day']]] as $window => [$ttl, $max]) {
            $key = 'otp:rl:' . $window . ':' . $phone10;
            Cache::add($key, 0, $ttl);
            if (Cache::increment($key) > $max) {
                Log::warning('OTP send limit reached', ['window' => $window]);
                return 'Too many OTP requests for this number. Please try again later.';
            }
        }
        return null;
    }

    /**
     * Send the OTP by Fast2SMS (DLT route). App logins use that app's autofill template when one is
     * configured (config otp.sms_autofill); everything else uses the normal OTP template.
     * @return array{ok: bool, reason: ?string, error: ?string, data: mixed}
     */
    public static function sendSms(string $number, string $otp, ?string $purpose = null): array
    {
        if (self::isTestAccount($number)) {
            return ['ok' => true, 'reason' => null, 'error' => null, 'data' => ['return' => true, 'test_account' => true]];
        }

        $apiKey = DB::table('systemflag')->where('name', 'msg91AuthKey')->value('value');
        $templateId = DB::table('systemflag')->where('name', 'msg91SendOtpTemplateId')->value('value');
        if (empty($apiKey) || empty($templateId)) {
            return ['ok' => false, 'reason' => 'config', 'error' => null, 'data' => null];
        }

        $variables = $otp . '|';
        $app = ['customer_login' => 'customer', 'astrologer_login' => 'astrologer', 'astrologer_register' => 'astrologer'][$purpose] ?? null;
        $autofill = $app ? config('otp.sms_autofill.' . $app) : null;
        if (!empty($autofill['template'])) {
            $templateId = $autofill['template'];
            if (!empty($autofill['hash'])) {
                $variables .= $autofill['hash'] . '|';
            }
        }

        try {
            $response = Http::timeout(30)
                ->withHeaders(['authorization' => $apiKey])
                ->asJson()
                ->post(self::SMS_URL, [
                    'route' => 'dlt',
                    'sender_id' => 'ASTREM',
                    'message' => $templateId,
                    'variables_values' => $variables,
                    'flash' => 0,
                    'numbers' => $number,
                ]);
        } catch (\Throwable $e) {
            Log::error('OTP SMS transport error', ['error' => class_basename($e), 'detail' => mb_substr($e->getMessage(), 0, 300)]);
            return ['ok' => false, 'reason' => 'transport', 'error' => $e->getMessage(), 'data' => null];
        }

        $data = $response->json();
        $ok = !empty($data['return']) && $data['return'] == true;
        if (!$ok) {
            // The provider's own reason (e.g. low balance, DLT template/sender problem) for staff; never sent to users.
            $gatewayMessage = is_array($data) ? ($data['message'] ?? null) : null;
            Log::warning('OTP SMS rejected by gateway', [
                'http_status' => $response->status(),
                'gateway_status_code' => is_array($data) ? ($data['status_code'] ?? null) : null,
                'gateway_message' => is_array($gatewayMessage) ? mb_substr(implode('; ', array_map('strval', $gatewayMessage)), 0, 300) : mb_substr((string) $gatewayMessage, 0, 300),
            ]);
        }
        return ['ok' => $ok, 'reason' => $ok ? null : 'gateway', 'error' => null, 'data' => $data];
    }

    /**
     * May the API reply contain the OTP? Never for a login the server verifies itself: the reply would
     * hand the code to whoever typed the number. (Test accounts use a fixed, known OTP.)
     */
    public static function mayReturnOtp(?string $phone, array $purposes): bool
    {
        if (!config('otp.return_in_response', true)) {
            return false;
        }
        $serverVerified = array_filter([
            config('otp.customer_verify_mode', 'shadow') === 'enforce' ? 'customer_login' : null,
            config('otp.astro_login_require_otp', false) ? 'astrologer_login' : null,
        ]);
        return self::isTestAccount($phone) || !array_intersect($purposes, $serverVerified);
    }

    public static function record(?string $phone, string $otp, string $purpose): void
    {
        OtpStore::put($phone, $otp, $purpose);
    }

    /** @return string 'ok' | 'invalid' | 'expired' | 'locked' */
    public static function verify(?string $phone, ?string $otp, string $purpose): string
    {
        $result = OtpStore::verify($phone, $otp, $purpose);
        if ($result !== 'ok') {
            Log::warning('OTP verification failed', ['purpose' => $purpose, 'result' => $result]);
        }
        return $result;
    }

    public static function message(string $result): string
    {
        return [
            'expired' => 'OTP expired. Please request a new OTP.',
            'locked' => 'Too many incorrect attempts. Please request a new OTP.',
        ][$result] ?? 'Invalid OTP. Please try again.';
    }

    /** Single-use token proving the phone was verified for $purpose (config otp.token_ttl). */
    public static function issueToken(?string $phone, string $purpose): ?string
    {
        $phone10 = OtpStore::phone10($phone);
        if ($phone10 === null) {
            return null;
        }
        $token = Str::random(64);
        Cache::put('otp:token:' . hash('sha256', $token), ['phone' => $phone10, 'purpose' => $purpose], (int) config('otp.token_ttl', 600));
        return $token;
    }

    /** Consume an otp_token; true only once, and only for the same phone and purpose. */
    public static function consumeToken(?string $token, ?string $phone, string $purpose): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }
        $entry = Cache::pull('otp:token:' . hash('sha256', $token));
        $ok = is_array($entry) && $entry['purpose'] === $purpose && $entry['phone'] === OtpStore::phone10($phone);
        if (!$ok) {
            Log::warning('otp_token rejected', ['purpose' => $purpose]);
        }
        return $ok;
    }
}
