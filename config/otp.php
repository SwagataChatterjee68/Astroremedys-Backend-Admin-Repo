<?php

/*
 | Server-side OTP authentication (Phase 2A).
 | Every value can be changed in .env; the config is not cached, so changes apply on the next request.
 */
return [
    // OTP lifetime in seconds (stored as an HMAC in Redis, single use).
    'ttl' => (int) env('OTP_TTL', 300),

    // Wrong attempts allowed before the OTP is locked.
    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),

    // Lifetime of the single-use otp_token issued by POST /api/otp/verify.
    'token_ttl' => (int) env('OTP_TOKEN_TTL', 600),

    // Keep returning otp / mobile_otp in send responses (required until Phase 2C).
    'return_in_response' => filter_var(env('OTP_RETURN_IN_RESPONSE', true), FILTER_VALIDATE_BOOLEAN),

    // customer/verifyOtpAndLogin: 'shadow' (log server result, legacy check decides) or 'enforce'.
    'customer_verify_mode' => env('OTP_CUSTOMER_VERIFY_MODE', 'shadow'),

    // loginAppAstrologer must carry a valid otp / otp_token (Phase 2C only).
    'astro_login_require_otp' => filter_var(env('ASTRO_LOGIN_REQUIRE_OTP', false), FILTER_VALIDATE_BOOLEAN),

    // astrologer/add must carry a valid otp_token (Phase 2C only). Logged when missing.
    'signup_require_otp_token' => filter_var(env('SIGNUP_REQUIRE_OTP_TOKEN', false), FILTER_VALIDATE_BOOLEAN),

    // Public POST /api/loginAppUser requires a server-verified otp / otp_token.
    'login_app_user_require_otp' => filter_var(env('LOGIN_APP_USER_REQUIRE_OTP', true), FILTER_VALIDATE_BOOLEAN),

    // Website Google sign-in ALWAYS requires a server-verified Firebase ID token; deliberately no flag
    // (an email-only fallback must not be switchable).

    // Per-phone send limits (existing per-IP route throttles still apply).
    'send_limits_enabled' => filter_var(env('OTP_SEND_LIMITS', true), FILTER_VALIDATE_BOOLEAN),
    'send_limits' => [
        'min_interval_seconds' => 30,
        'per_hour' => 5,
        'per_day' => 10,
    ],

    // Android OTP autofill: the SMS must end with the app's 11-character hash (case-sensitive).
    // template = Fast2SMS message id of a DLT-approved text for that app; empty = normal OTP SMS.
    // hash     = sent as the template's 2nd variable; leave empty if the hash is fixed text in the template.
    'sms_autofill' => [
        'customer' => [
            'template' => env('OTP_SMS_TEMPLATE_CUSTOMER'),
            'hash' => env('OTP_SMS_HASH_CUSTOMER'),
        ],
        'astrologer' => [
            'template' => env('OTP_SMS_TEMPLATE_ASTROLOGER'),
            'hash' => env('OTP_SMS_HASH_ASTROLOGER'),
        ],
    ],

    // Purposes an OTP can be issued for; an OTP only verifies for the purpose it was sent for.
    'purposes' => ['customer_login', 'astrologer_login', 'astrologer_register', 'web_login', 'web_signup', 'public_account_deletion'],

    // Purposes for which POST /api/otp/verify may issue an otp_token.
    'token_purposes' => ['customer_login', 'astrologer_login', 'astrologer_register'],

    // Fixed test mobile numbers (no SMS sent; predefined test OTP returned for on-device apps, any 6-digit OTP accepted server-side).
    'test_accounts' => [
        'customer' => env('OTP_TEST_CUSTOMER_PHONE', '9999999901'),
        'astrologer' => env('OTP_TEST_ASTROLOGER_PHONE', '9999999902'),
        'test_otp' => env('OTP_TEST_CODE', '123456'),
    ],
];
