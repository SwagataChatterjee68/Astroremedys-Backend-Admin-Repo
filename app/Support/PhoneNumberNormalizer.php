<?php

namespace App\Support;

/**
 * Normalizes Indian mobile numbers and validates UPI VPAs without truncating
 * valid 10-digit numbers that happen to start with '91' (e.g. 9112345678).
 */
class PhoneNumberNormalizer
{
    /**
     * Normalize an Indian mobile number:
     * - Strip non-digits.
     * - Strip '91' ONLY when input has 12 digits starting with '91'.
     * - Strip leading '0' ONLY when input has 11 digits starting with '0'.
     * - Require final number to be exactly 10 digits starting with 6-9.
     */
    public static function normalizeIndianMobile(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', trim($raw));
        if ($digits === '') {
            return null;
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (preg_match('/^[6-9]\d{9}$/', $digits) !== 1) {
            return null;
        }

        return $digits;
    }

    /**
     * Best-effort normalization for lookup queries: returns normalized 10-digit
     * Indian mobile when valid, or trimmed digits/string otherwise.
     */
    public static function normalizeForLookup(?string $raw): string
    {
        $normalized = self::normalizeIndianMobile($raw);
        if ($normalized !== null) {
            return $normalized;
        }

        return trim((string) $raw);
    }

    /**
     * Validate legitimate Indian UPI VPA formats (e.g. name@okicici, 9876543210@ybl,
     * shop.123@hdfcbank, user_name-1@sbi).
     */
    public static function isValidUpi(?string $raw): bool
    {
        if ($raw === null) {
            return false;
        }

        $vpa = trim($raw);
        if ($vpa === '' || strlen($vpa) > 320 || str_contains($vpa, ' ')) {
            return false;
        }

        return preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,254}[a-zA-Z0-9]?@[a-zA-Z0-9][a-zA-Z0-9.-]{1,62}[a-zA-Z0-9]$/', $vpa) === 1;
    }
}

