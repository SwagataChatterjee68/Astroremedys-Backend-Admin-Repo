<?php

/*
 | Global "astrologer is now online" push (App\Services\AstrologerOnlineNotifier).
 | One FCM HTTP v1 message to a topic that only the Customer app subscribes to.
 | Keep disabled until the Customer app subscribes to the topic (and the Astrologer app does not).
 | Config is not cached on this server: .env changes apply on the next request.
 */
return [
    'enabled' => filter_var(env('ASTRO_ONLINE_NOTIFY_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    // FCM topic the Customer app subscribes to (FCM topic name rules: [a-zA-Z0-9-_.~%]).
    'topic' => env('ASTRO_ONLINE_TOPIC', 'astrologer_online'),

    // data.body.notificationType (41 is not used by any other backend notification).
    'notification_type' => (int) env('ASTRO_ONLINE_NOTIFICATION_TYPE', 41),

    // Also send the online push when the Astrologer app is opened again after a long break: first heartbeat after
    // more than resume_after_minutes of silence while chatStatus or callStatus is Online
    // (AstrologerController::heartbeat). Minimising or reopening the app within that time sends nothing.
    'notify_on_resume' => filter_var(env('ASTRO_ONLINE_NOTIFY_ON_RESUME', false), FILTER_VALIDATE_BOOLEAN),

    'resume_after_minutes' => (int) env('ASTRO_ONLINE_RESUME_AFTER_MINUTES', 360),

    // At most one broadcast per astrologer within this window.
    'cooldown_minutes' => (int) env('ASTRO_ONLINE_COOLDOWN_MINUTES', 30),

    // "{Astrologer} is Live Now!" push on Go Live (same topic, data.body.notificationType 42, event astrologer_live).
    // Follows the online switch unless ASTRO_LIVE_NOTIFY_ENABLED is set explicitly.
    'live_enabled' => filter_var(env('ASTRO_LIVE_NOTIFY_ENABLED', env('ASTRO_ONLINE_NOTIFY_ENABLED', false)), FILTER_VALIDATE_BOOLEAN),
    'live_notification_type' => (int) env('ASTRO_LIVE_NOTIFICATION_TYPE', 42),
    'live_cooldown_minutes' => (int) env('ASTRO_LIVE_COOLDOWN_MINUTES', 10),

    // true: send both pushes to every active Customer device token (FCMService::send). false: send them to the
    // topic instead. Never both: phones subscribed to the topic would show the notification twice.
    'device_fanout' => filter_var(env('ASTRO_ONLINE_DEVICE_FANOUT', true), FILTER_VALIDATE_BOOLEAN),

    // Android channel created by the Customer app (same channel as Consultation/Reiki notifications).
    'android_channel' => env('ASTRO_ONLINE_ANDROID_CHANNEL', 'high_importance_notifications'),

    // Single standard notification sound (not continuous call ringtone 'app_sound') for online/live pushes.
    'android_sound' => env('ASTRO_ONLINE_ANDROID_SOUND', 'default'),
    'apns_sound' => env('ASTRO_ONLINE_APNS_SOUND', 'default'),

    // Log level for successful broadcasts (production LOG_LEVEL is "warning"; set this to "warning" to keep them).
    'success_log_level' => env('ASTRO_ONLINE_SUCCESS_LOG_LEVEL', 'info'),

    // Diagnostic trace of every status toggle (switch state, before/after statuses, transition decision, identity
    // check, cooldown, FCM result), written at "warning" so it survives LOG_LEVEL=warning. Never logs tokens or keys.
    // For debugging only: turn off afterwards.
    'debug_log' => filter_var(env('ASTRO_ONLINE_DEBUG_LOG', false), FILTER_VALIDATE_BOOLEAN),
];
