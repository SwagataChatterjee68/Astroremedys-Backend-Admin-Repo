<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Promo Code System Feature Flag
    |--------------------------------------------------------------------------
    | Disabled by default until staging verification and production rollout.
    */
    'enabled' => filter_var(env('PROMO_CODES_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Reservation TTL (minutes)
    |--------------------------------------------------------------------------
    | How long a RESERVED promo usage holds quota during checkout/payment.
    */
    'reservation_ttl_minutes' => (int) env('PROMO_RESERVATION_TTL_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Eligible Services
    |--------------------------------------------------------------------------
    | Only these four services may use promo codes.
    */
    'eligible_services' => [
        'puja',
        'consultation',
        'reiki',
        'astro_shop',
    ],
];

