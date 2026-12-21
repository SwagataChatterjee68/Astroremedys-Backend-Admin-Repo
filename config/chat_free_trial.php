<?php

/*
 * Normal-chat free trial ("ChatFreeTrialMode"). Calls and emergency chats never read this file.
 *
 *   legacy          existing behaviour: one free chat per customer for life (systemflag FirstFreeChat),
 *                   ₹50 minimum wallet balance for it (FirstFreeChatRecharge / MinAmountFreeChatCall).
 *   per_astrologer  "First Chat Free": the first free_seconds of a chat are free, once per customer + astrologer
 *                   pair. The trial is claimed when the customer confirms the accepted chat (the actual start)
 *                   and is never given back, however early the chat ends. Unused free time is not carried over.
 *                   No minimum balance for the free part.
 *
 * Switch with CHAT_FREE_TRIAL_MODE in .env. Only takes effect once both chat free-trial migrations have run;
 * until then the code behaves as legacy.
 */
return [
    'mode' => env('CHAT_FREE_TRIAL_MODE', 'legacy'),

    // Free seconds at the start of a customer's first chat with each astrologer (was 300 before 2026-12).
    // Chats already started keep the value stored in chatrequest.free_seconds when they started.
    'free_seconds' => 120,

    // Upper limit for one chat (initial grant plus extensions).
    'max_chat_seconds' => 7200,

    // Largest single extension accepted by updatechatMinute in per_astrologer mode.
    'max_extension_seconds' => 600,
];
