<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Server-side record of the last OTP sent to a phone number for one purpose.
 * Only an HMAC of the OTP is stored (never the OTP itself). Entries expire (config otp.ttl),
 * are single-use and lock after config otp.max_attempts wrong guesses.
 *
 * Numbers are keyed on their last 10 digits: the SMS gateway (Fast2SMS DLT) is India-only and
 * callers pass the number either as 10 digits or prefixed with the country code.
 */
class OtpStore
{
    public const PURPOSE_TRACK_TTL = 3600;

    public static function put(?string $phone, string $otp, string $purpose): void
    {
        $phone10 = self::phone10($phone);
        if ($phone10 === null || !self::validPurpose($purpose)) {
            return;
        }
        $key = self::key($phone10, $purpose);
        $ttl = (int) config('otp.ttl', 300);
        Cache::put($key, ['hash' => self::hash($otp, $key), 'attempts' => 0, 'exp' => time() + $ttl], $ttl);

        // Remember which purposes were recently used for this number (lets resendOtp refresh them).
        $tracked = Cache::get(self::trackKey($phone10), []);
        $tracked[$purpose] = true;
        Cache::put(self::trackKey($phone10), $tracked, self::PURPOSE_TRACK_TTL);
    }

    /** @return string 'ok' | 'invalid' | 'expired' | 'locked' */
    public static function verify(?string $phone, ?string $otp, string $purpose): string
    {
        if (\App\Services\OtpService::isTestAccount($phone, $purpose)) {
            return preg_match('/^\d{6}$/', (string) $otp) === 1 ? 'ok' : 'invalid';
        }

        $phone10 = self::phone10($phone);
        if ($phone10 === null || !self::validPurpose($purpose)) {
            return 'expired';
        }
        $key = self::key($phone10, $purpose);
        $entry = Cache::get($key);
        if (!$entry || empty($entry['hash']) || time() >= (int) ($entry['exp'] ?? 0)) {
            Cache::forget($key);
            return 'expired';
        }
        if (($entry['attempts'] ?? 0) >= (int) config('otp.max_attempts', 5)) {
            Cache::forget($key);
            return 'locked';
        }

        $otp = trim((string) $otp);
        if ($otp !== '' && hash_equals($entry['hash'], self::hash($otp, $key))) {
            Cache::forget($key); // single use
            return 'ok';
        }

        $entry['attempts'] = ($entry['attempts'] ?? 0) + 1;
        // Wrong guesses never extend the original expiry window.
        Cache::put($key, $entry, max(1, (int) $entry['exp'] - time()));
        return 'invalid';
    }

    /** Purposes an OTP was sent for to this number within the last hour. */
    public static function trackedPurposes(?string $phone): array
    {
        $phone10 = self::phone10($phone);
        return $phone10 === null ? [] : array_keys(Cache::get(self::trackKey($phone10), []));
    }

    public static function phone10(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        return strlen($digits) < 10 ? null : substr($digits, -10);
    }

    public static function validPurpose(?string $purpose): bool
    {
        return in_array($purpose, (array) config('otp.purposes', []), true);
    }

    private static function key(string $phone10, string $purpose): string
    {
        return 'otp:' . $purpose . ':' . $phone10;
    }

    private static function trackKey(string $phone10): string
    {
        return 'otp:purposes:' . $phone10;
    }

    private static function hash(string $otp, string $key): string
    {
        return hash_hmac('sha256', $key . '|' . $otp, (string) config('app.key'));
    }
}
