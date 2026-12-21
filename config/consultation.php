<?php

/*
 | Consultation with Expert / Reiki scheduled-session settings (consultation_bookings, is_reiki 0/1).
 | Config is not cached on this server: .env changes apply on the next request.
 | Session timing (early join, late grace, ringing timeout, max attempts) stays in systemflag as before.
 */
return [
    // Numeric FCM notificationType per event group (sent inside data.body). Must match both apps.
    'notification_types' => [
        'booking_request' => (int) env('CONSULT_NT_BOOKING_REQUEST', 33), // to Astrologer: new booking to accept/reject
        'booking_update'  => (int) env('CONSULT_NT_BOOKING_UPDATE', 34),  // to Customer: booked/accepted/rejected/cancelled/rescheduled
        'reminder'        => (int) env('CONSULT_NT_REMINDER', 35),        // both: slot reminder / slot starting
        'incoming_call'   => (int) env('CONSULT_NT_INCOMING_CALL', 36),   // to Astrologer: incoming scheduled call
        'call_update'     => (int) env('CONSULT_NT_CALL_UPDATE', 37),     // call accepted/declined/unanswered
        'session'         => (int) env('CONSULT_NT_SESSION', 38),         // session connected / ending soon / ended
        'outcome'         => (int) env('CONSULT_NT_OUTCOME', 39),         // completed / missed
    ],

    'android_channel' => env('CONSULT_ANDROID_CHANNEL', 'high_importance_notifications'),

    // Incoming-call push as a data-only message (no visible notification block) so the Astrologer app can show a
    // full-screen call UI. Keep false until the Astrologer app handles the data message, otherwise nothing is shown.
    'incoming_call_data_only' => filter_var(env('CONSULT_INCOMING_CALL_DATA_ONLY', false), FILTER_VALIDATE_BOOLEAN),

    // Agora tokens for scheduled sessions expire at the slot end (+ grace) instead of a fixed 2 hours, so Agora drops
    // both participants at slot end even if the apps are backgrounded or closed.
    'token_expire_at_slot_end' => filter_var(env('CONSULT_TOKEN_EXPIRE_AT_SLOT_END', true), FILTER_VALIDATE_BOOLEAN),
    'slot_end_grace_seconds'   => (int) env('CONSULT_SLOT_END_GRACE_SECONDS', 60),

    // Reminders sent by consultation:send-reminders (needs the Laravel scheduler / cron).
    'reminder_minutes_before' => (int) env('CONSULT_REMINDER_MINUTES_BEFORE', 10),

    // Security switches. false = log-only (current app builds keep working); true = enforce.
    'require_auth'              => filter_var(env('CONSULT_REQUIRE_AUTH', false), FILTER_VALIDATE_BOOLEAN),
    'require_payment_signature' => filter_var(env('CONSULT_REQUIRE_PAYMENT_SIGNATURE', false), FILTER_VALIDATE_BOOLEAN),
];
