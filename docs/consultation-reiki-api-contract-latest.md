# Consultation & Reiki — API Contract (latest lifecycle)

Audience: Customer and Astrologer Flutter developers. Generated on 2026-11-19 from the **current backend code**:
every request/response below was produced by calling the real endpoints (inside a database transaction that was
rolled back, with FCM and Agora REST faked and a controlled clock). Nothing was sent or stored.
Placeholders: `<agora_rtc_token>`, `<agora_app_id>`, `<image_url>`, `<redacted>`, names ("Customer Name", "Expert Name", …).
Large nested objects are collapsed and marked (`<astrologer profile object …>`, `<customer profile object>`,
`"... (N items in total, same shape)"`, `"<same items as data>"`); everything else is verbatim.

Example timeline used throughout (Asia/Kolkata): slot **2026-11-19 12:14:00 → 2026-11-19 12:24:00** (10 minutes).

---

## 0. Rules that changed in this release (read first)

| Topic | Rule now |
|---|---|
| Call window | exactly the booked slot: **start ≤ now < end** (Asia/Kolkata, from `booking_date` + `booking_time`, end = `end_time` or start + `duration`). No 5-minute early start, no 15-minute late window. `early_join_minutes` and `late_grace_minutes` are always `0`. |
| Before start | initiate / join → HTTP 400 `"Scheduled session has not started yet."` |
| Ordinary disconnect (call dropped, app closed/backgrounded, network lost) | call **`leaveScheduledSession`** (or `endScheduledSession` with `"mode":"leave"` or `"final":false`). The session stays `in_progress`, `can_rejoin` = `true`, nothing is completed or settled, no push. |
| Explicit End button | `endScheduledSession` (no mode) — **unchanged**: completes and settles immediately, sends `session_ended` + `consultation_completed`. |
| Rejoin | only while `can_rejoin` is `true`: `getAppointmentDetails` → use `data.agora` → join Agora → `joinScheduledSession`. **Do not call `initiateScheduledSession` to rejoin** (it answers "Session is already in progress."). |
| Slot end, connected at least once | `completed` (settled once; `session_ended` with `endReason: "slot_end"` + `consultation_completed` to both). `booking_status` / `session_status` are never `in_progress` after the slot end. |
| Slot end, never connected | `missed` (`consultation_missed` to both). |
| After slot end | initiate / join / accept call → HTTP 400; no Agora credentials are returned anywhere. |
| New fields | `can_rejoin` (booking object, all endpoints that return a booking); `data.agora.tokenExpiresAt` and `data.agora.session_end_at` in `getAppointmentDetails`. |
| New route | `POST /api/leaveScheduledSession`. |

Slot-end processing runs when the booking is read (details, lists, availability, call details) or acted on (initiate,
join, accept), and by `consultation:process-sessions` if a scheduler runs it. It applies to slots that ended within the
last 6 hours; older unfinished bookings are reported correctly (`completed`/`missed`, no Rejoin, no credentials) but are
not settled automatically.

---

## 1. Conventions

| Item | Value |
|---|---|
| Base URL | `https://astroremedys.com/api/` |
| Method | `POST` (routes marked GET+POST also accept GET) |
| Headers | `Content-Type: application/json`, `Accept: application/json`, `Authorization: Bearer <JWT>` |
| Booking id | `booking_id` (aliases accepted: `bookingId`, `id`) |
| Times | Asia/Kolkata `YYYY-MM-DD HH:mm:ss`; `tokenExpiresAt` = Unix seconds |
| Agora UID | Customer = `user_id`; Astrologer = `astrologer_id + 500000` |
| Token expiry | slot end + 60 s (`tokenExpiresAt`); in this timeline `1795071300` |

Always read the `status` field in the body as well as the HTTP code.

### Routes and authentication

| Endpoint | Route | Route middleware | Identity check in code |
|---|---|---|---|
| initiateScheduledSession | `POST /api/initiateScheduledSession` | none | **enforced**: booking customer only (403) |
| joinScheduledSession | `POST /api/joinScheduledSession` (+ aliases `joinAppointmentSession`, `joinConsultationSession`, `joinVideoSession`, `joinCallSession`) | none | **enforced**: 401 without token, 403 wrong participant |
| leaveScheduledSession | `POST /api/leaveScheduledSession` (new) | none | **enforced** (same as end): 401 / 403 |
| endScheduledSession | `POST /api/endScheduledSession` (+ `completeAppointmentSession`, `completeConsultationSession`) | none | **enforced**: 401 / 403 |
| getAppointmentDetails | `POST /api/getAppointmentDetails` | none | log-only today (`CONSULT_REQUIRE_AUTH=false`); Agora credentials only for the booking's own customer/astrologer |
| getSessionAvailability | `GET|POST /api/getSessionAvailability` | none | 403 for a different authenticated user |
| getIncomingScheduledCalls | `GET|POST /api/getIncomingScheduledCalls` | `api.auth` (401 without JWT) | astrologer's own calls only |
| acceptScheduledCall (context) | `POST /api/acceptScheduledCall` | `api.auth` | assigned astrologer only |
| getCustomerAppointments | `GET|POST /api/getCustomerAppointments` (+ 7 aliases) | none | log-only today |
| getPractitionerAppointments | `POST /api/getPractitionerAppointments` | none | log-only today; requires `astrologer_id` |

---

## 2. State matrix (from `getAppointmentDetails`, captured)

| Scenario | booking_status | session_status | availability_state | can_initiate_call | can_rejoin | can_join | is_ongoing | data.agora |
|---|---|---|---|---|---|---|---|---|
| 1 before slot start | `upcoming` | `pending` | `too_early` | false | false | false | false | null |
| 2a slot started, no call yet | `ready` | `ready` | `ready` | true | false | true | false | present |
| 2b ringing | `ringing` | `ringing` | `ringing` | false | false | true | false | present |
| 2c connected (in progress) | `in_progress` | `in_progress` | `ongoing` | false | true | true | true | present |
| 3 disconnected, rejoin allowed | `in_progress` | `in_progress` | `ongoing` | false | true | true | true | present |
| 4 after explicit End | `completed` | `completed` | `completed` | false | false | false | false | null |
| 5 after slot end: COMPLETED | `completed` | `completed` | `completed` | false | false | false | false | null |
| 6 after slot end: MISSED | `missed` | `missed` | `missed` | false | false | false | false | null |

Value sets: `booking_status` ∈ pending, upcoming, ready, ringing, in_progress, completed, missed, rejected, cancelled ·
`session_status` ∈ pending, ready, ringing, in_progress, completed, missed, cancelled ·
`availability_state` ∈ pending_acceptance, too_early, ready, ringing, ongoing, completed, expired, missed, cancelled.

Field locations: `booking_status`, `session_status`, `availability_state`, `can_initiate_call`, `can_rejoin`, `can_join`,
`is_ongoing`, `slot_start_datetime`, `slot_end_datetime`, `session_message` are top-level fields of the **booking object**
(`data` in details/end/leave responses; each item of `data` in lists). `getSessionAvailability` returns its own flat
object (`data.availability_state`, `data.can_initiate_call`, …; it has no `can_rejoin`).

Booking object keys (getAppointmentDetails, connected session): `id`, `user_id`, `astrologer_id`, `consultation_service_id`, `is_reiki`, `booking_date`, `booking_time`, `duration`, `end_time`, `amount`, `gst`, `coupon_discount`, `total_amount`, `coupon_code`, `payment_method`, `payment_id`, `payment_status`, `status`, `practitioner_acceptance`, `accepted_at`, `rejection_reason`, `session_status`, `session_start_time`, `session_end_time`, `actual_duration`, `session_channel`, `channel_name`, `call_initiated_at`, `call_accepted_at`, `customer_joined_at`, `astrologer_joined_at`, `call_attempts_count`, `cancelled_by`, `cancellation_reason`, `cancelled_at`, `refund_amount`, `refund_status`, `refund_method`, `refund_txn_id`, `commission_percentage`, `commission_amount`, `astrologer_earning`, `settlement_status`, `created_at`, `updated_at`, `agora`, `astrologerName`, `astrologer_name`, `astrologerProfileImage`, `astrologer_profile_image`, `profileImage`, `profile_image`, `astrologerId`, `booking_status`, `service_name`, `images`, `is_session_active`, `is_slot_active`, `availability_state`, `can_initiate_call`, `can_rejoin`, `is_ringing`, `is_ongoing`, `expect_incoming_call`, `can_join`, `can_join_video`, `can_join_call`, `can_join_audio`, `allow_video`, `allow_call`, `video_active`, `call_active`, `slot_status`, `slot_start_datetime`, `slot_end_datetime`, `session_actions`, `session_message`, `user`, `astrologer`, `histories`, `call_attempts`

---

## 3. Scenario: before slot start

**details: 1 before slot start** — `POST /api/getAppointmentDetails` (Customer JWT, server time 2026-11-19 12:13:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 383,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "confirmed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "pending",
        "session_start_time": null,
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": null,
        "channel_name": "consultation_session_383",
        "call_initiated_at": null,
        "call_accepted_at": null,
        "customer_joined_at": null,
        "astrologer_joined_at": null,
        "call_attempts_count": 0,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": null,
        "commission_amount": null,
        "astrologer_earning": null,
        "settlement_status": "pending",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:34:05.000000Z",
        "agora": null,
        "astrologerName": "Expert Name",
        "astrologer_name": "Expert Name",
        "astrologerProfileImage": "<image_url>",
        "astrologer_profile_image": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "booking_status": "upcoming",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": false,
        "is_slot_active": false,
        "availability_state": "too_early",
        "can_initiate_call": false,
        "can_rejoin": false,
        "is_ringing": false,
        "is_ongoing": false,
        "expect_incoming_call": false,
        "can_join": false,
        "can_join_video": false,
        "can_join_call": false,
        "can_join_audio": false,
        "allow_video": false,
        "allow_call": false,
        "video_active": false,
        "call_active": false,
        "slot_status": "upcoming",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": false,
                "enabled": false,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": false,
                "enabled": false,
                "icon": "call"
            }
        ],
        "session_message": "Scheduled session has not started yet. It starts at 12:14 PM on 19 Nov, 2026.",
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
        "histories": [],
        "call_attempts": []
    }
}
```

**initiate: before start** — `POST /api/initiateScheduledSession` (Customer JWT, server time 2026-11-19 12:13:00) → **HTTP 400**

Request:
```json
{
    "booking_id": 383,
    "call_type": "audio"
}
```
Response:
```json
{
    "status": 400,
    "message": "Scheduled session has not started yet.",
    "session_message": "Scheduled session has not started yet. It starts at 12:14 PM on 19 Nov, 2026.",
    "availability_state": "too_early",
    "slot_start_datetime": "2026-11-19 12:14:00",
    "seconds_until_window_opens": 60
}
```

**join: before start** — `POST /api/joinScheduledSession` (Customer JWT, server time 2026-11-19 12:13:00) → **HTTP 400**

Request:
```json
{
    "booking_id": 383,
    "participant": "customer"
}
```
Response:
```json
{
    "status": 400,
    "message": "Scheduled session has not started yet.",
    "session_message": "Scheduled session has not started yet. It starts at 12:14 PM on 19 Nov, 2026.",
    "availability_state": "too_early",
    "booking_status": "upcoming",
    "can_rejoin": false,
    "slot_start_datetime": "2026-11-19 12:14:00",
    "slot_end_datetime": "2026-11-19 12:24:00"
}
```

**availability: before start** — `POST /api/getSessionAvailability` (Customer JWT, server time 2026-11-19 12:13:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Session availability retrieved successfully.",
    "data": {
        "booking_id": 383,
        "service_name": "Palmistry",
        "is_reiki": 0,
        "booking_status": "confirmed",
        "practitioner_acceptance": "accepted",
        "session_status": "pending",
        "scheduled_start_time": "2026-11-19 12:14:00",
        "scheduled_end_time": "2026-11-19 12:24:00",
        "session_duration": 10,
        "availability_state": "too_early",
        "can_initiate_call": false,
        "is_ringing": false,
        "is_ongoing": false,
        "expect_incoming_call": false,
        "seconds_until_window_opens": 60,
        "seconds_until_window_expires": 660,
        "early_join_minutes": 0,
        "late_grace_minutes": 0,
        "ringing_timeout_seconds": 60,
        "call_attempts_count": 0,
        "max_call_attempts": 5,
        "permitted_call_types": [
            "audio",
            "video"
        ],
        "session_message": "Scheduled session has not started yet. It starts at 12:14 PM on 19 Nov, 2026."
    }
}
```

**incoming: none ringing** — `POST /api/getIncomingScheduledCalls` (Astrologer JWT, server time 2026-11-19 12:13:00) → **HTTP 200**

Request:
```json
{}
```
Response:
```json
{
    "status": 200,
    "message": "Incoming scheduled calls retrieved successfully.",
    "total": 0,
    "data": null,
    "calls": []
}
```


---

## 4. Scenario: during an active slot

**details: 2a slot started, no call yet** — `POST /api/getAppointmentDetails` (Customer JWT, server time 2026-11-19 12:14:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 383,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "confirmed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "ready",
        "session_start_time": null,
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": null,
        "channel_name": "consultation_session_383",
        "call_initiated_at": null,
        "call_accepted_at": null,
        "customer_joined_at": null,
        "astrologer_joined_at": null,
        "call_attempts_count": 0,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": null,
        "commission_amount": null,
        "astrologer_earning": null,
        "settlement_status": "pending",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:44:00.000000Z",
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_session_383",
            "token": "<agora_rtc_token>",
            "uid": 196,
            "tokenExpiresAt": 1795071300,
            "session_end_at": "2026-11-19 12:24:00"
        },
        "astrologerName": "Expert Name",
        "astrologer_name": "Expert Name",
        "astrologerProfileImage": "<image_url>",
        "astrologer_profile_image": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "booking_status": "ready",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": true,
        "is_slot_active": true,
        "availability_state": "ready",
        "can_initiate_call": true,
        "can_rejoin": false,
        "is_ringing": false,
        "is_ongoing": false,
        "expect_incoming_call": false,
        "can_join": true,
        "can_join_video": true,
        "can_join_call": true,
        "can_join_audio": true,
        "allow_video": true,
        "allow_call": true,
        "video_active": true,
        "call_active": true,
        "slot_status": "active",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": true,
                "enabled": true,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": true,
                "enabled": true,
                "icon": "call"
            }
        ],
        "session_message": "Session is ready. You can initiate the call.",
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
        "histories": [],
        "call_attempts": []
    }
}
```
⚠️ Before any call exists, `data.channel_name` / `data.agora.channelName` is the placeholder `consultation_session_{bookingId}` (existing behaviour). **Do not join it.** Start the call with `initiateScheduledSession` (Customer) and use the channel/credentials it returns; the Astrologer uses `acceptScheduledCall`.

**availability: slot started** — `POST /api/getSessionAvailability` (Customer JWT, server time 2026-11-19 12:14:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Session availability retrieved successfully.",
    "data": {
        "booking_id": 383,
        "service_name": "Palmistry",
        "is_reiki": 0,
        "booking_status": "confirmed",
        "practitioner_acceptance": "accepted",
        "session_status": "ready",
        "scheduled_start_time": "2026-11-19 12:14:00",
        "scheduled_end_time": "2026-11-19 12:24:00",
        "session_duration": 10,
        "availability_state": "ready",
        "can_initiate_call": true,
        "is_ringing": false,
        "is_ongoing": false,
        "expect_incoming_call": false,
        "seconds_until_window_opens": 0,
        "seconds_until_window_expires": 600,
        "early_join_minutes": 0,
        "late_grace_minutes": 0,
        "ringing_timeout_seconds": 60,
        "call_attempts_count": 0,
        "max_call_attempts": 5,
        "permitted_call_types": [
            "audio",
            "video"
        ],
        "session_message": "Session is ready. You can initiate the call."
    }
}
```

**initiate: at slot start** — `POST /api/initiateScheduledSession` (Customer JWT, server time 2026-11-19 12:14:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383,
    "call_type": "video"
}
```
Response:
```json
{
    "status": 200,
    "message": "Call initiated. Waiting for practitioner to connect.",
    "data": {
        "booking_id": 383,
        "channel_name": "consultation_383_att1_b5def647",
        "call_type": "video",
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_383_att1_b5def647",
            "token": "<agora_rtc_token>",
            "uid": 196,
            "tokenExpiresAt": 1795071300
        },
        "session_end_at": "2026-11-19 12:24:00",
        "session_status": "ringing",
        "ringing_timeout_seconds": 60,
        "attempt_id": 114,
        "attempt": 1
    }
}
```

Agora credentials: **`data.agora`** (`appId`, `channelName`, `token`, `uid`, `tokenExpiresAt`) and `data.session_end_at`.

**initiate: repeat while ringing** — `POST /api/initiateScheduledSession` (Customer JWT, server time 2026-11-19 12:14:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383,
    "call_type": "video"
}
```
Response:
```json
{
    "status": 200,
    "message": "Call is already ringing. Waiting for practitioner to connect.",
    "data": {
        "booking_id": 383,
        "channel_name": "consultation_383_att1_b5def647",
        "call_type": "video",
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_383_att1_b5def647",
            "token": "<agora_rtc_token>",
            "uid": 196
        },
        "session_status": "ringing",
        "ringing_timeout_seconds": 60,
        "attempt": 1
    }
}
```

Note: the repeat response has no `tokenExpiresAt`, `session_end_at` or `attempt_id` — keep them from the first response.

**incoming: list** — `POST /api/getIncomingScheduledCalls` (Astrologer JWT, server time 2026-11-19 12:14:00) → **HTTP 200**

Request:
```json
{}
```
Response:
```json
{
    "status": 200,
    "message": "Incoming scheduled calls retrieved successfully.",
    "total": 1,
    "data": {
        "attempt_id": 114,
        "booking_id": 383,
        "status": "ringing",
        "is_reiki": 0,
        "service_type": "consultation",
        "service_name": "Palmistry",
        "call_type": "video",
        "call_type_numeric": 11,
        "callType": "video",
        "is_video": true,
        "is_audio": false,
        "expires_in_seconds": 60,
        "channel_name": "consultation_383_att1_b5def647",
        "customer": {
            "id": 196,
            "name": "Customer Name",
            "profile": "<image_url>"
        }
    },
    "calls": [
        {
            "attempt_id": 114,
            "booking_id": 383,
            "status": "ringing",
            "is_reiki": 0,
            "service_type": "consultation",
            "service_name": "Palmistry",
            "call_type": "video",
            "call_type_numeric": 11,
            "callType": "video",
            "is_video": true,
            "is_audio": false,
            "expires_in_seconds": 60,
            "channel_name": "consultation_383_att1_b5def647",
            "customer": {
                "id": 196,
                "name": "Customer Name",
                "profile": "<image_url>"
            }
        }
    ]
}
```

**incoming: one booking** — `POST /api/getIncomingScheduledCalls` (Astrologer JWT, server time 2026-11-19 12:14:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Incoming scheduled call retrieved successfully.",
    "data": {
        "attempt_id": 114,
        "booking_id": 383,
        "status": "ringing",
        "is_reiki": 0,
        "service_type": "consultation",
        "service_name": "Palmistry",
        "call_type": "video",
        "call_type_numeric": 11,
        "callType": "video",
        "is_video": true,
        "is_audio": false,
        "expires_in_seconds": 60,
        "channel_name": "consultation_383_att1_b5def647",
        "customer": {
            "id": 196,
            "name": "Customer Name",
            "profile": "<image_url>"
        }
    }
}
```

**accept: astrologer accepts** — `POST /api/acceptScheduledCall` (Astrologer JWT, server time 2026-11-19 12:14:15) → **HTTP 200**

Request:
```json
{
    "booking_id": 383,
    "attempt_id": 114
}
```
Response:
```json
{
    "status": 200,
    "message": "Call attempt accepted successfully.",
    "data": {
        "attempt_id": 114,
        "booking_id": 383,
        "status": "accepted",
        "channel_name": "consultation_383_att1_b5def647",
        "call_type": "video",
        "call_type_numeric": 11,
        "callType": "video",
        "is_video": true,
        "is_audio": false,
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_383_att1_b5def647",
            "token": "<agora_rtc_token>",
            "uid": 500111,
            "tokenExpiresAt": 1795071300
        },
        "session_end_at": "2026-11-19 12:24:00"
    }
}
```

Astrologer Agora credentials: **`data.agora`** (uid = astrologer_id + 500000) and `data.session_end_at`.

**join: customer first** — `POST /api/joinScheduledSession` (Customer JWT, server time 2026-11-19 12:14:15) → **HTTP 200**

Request:
```json
{
    "booking_id": 383,
    "participant": "customer"
}
```
Response:
```json
{
    "status": 200,
    "message": "Waiting for peer to join media channel.",
    "data": {
        "booking_id": 383,
        "participant": "customer",
        "is_connected": false,
        "session_status": "ringing",
        "session_start_time": null,
        "customer_joined": true,
        "astrologer_joined": false
    }
}
```

**join: astrologer connects** — `POST /api/joinScheduledSession` (Astrologer JWT, server time 2026-11-19 12:14:15) → **HTTP 200**

Request:
```json
{
    "booking_id": 383,
    "participant": "astrologer"
}
```
Response:
```json
{
    "status": 200,
    "message": "Session is fully connected and ongoing.",
    "data": {
        "booking_id": 383,
        "participant": "astrologer",
        "is_connected": true,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 12:14:15",
        "customer_joined": true,
        "astrologer_joined": true
    }
}
```

**details: 2c connected (in progress)** — `POST /api/getAppointmentDetails` (Customer JWT, server time 2026-11-19 12:14:15) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 383,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "confirmed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 12:14:15",
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": "agora_video",
        "channel_name": "consultation_383_att1_b5def647",
        "call_initiated_at": "2026-11-19 12:14:00",
        "call_accepted_at": "2026-11-19 12:14:15",
        "customer_joined_at": "2026-11-19 12:14:15",
        "astrologer_joined_at": "2026-11-19 12:14:15",
        "call_attempts_count": 1,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": null,
        "commission_amount": null,
        "astrologer_earning": null,
        "settlement_status": "pending",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:44:15.000000Z",
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_383_att1_b5def647",
            "token": "<agora_rtc_token>",
            "uid": 196,
            "tokenExpiresAt": 1795071300,
            "session_end_at": "2026-11-19 12:24:00"
        },
        "astrologerName": "Expert Name",
        "astrologer_name": "Expert Name",
        "astrologerProfileImage": "<image_url>",
        "astrologer_profile_image": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "booking_status": "in_progress",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": true,
        "is_slot_active": true,
        "availability_state": "ongoing",
        "can_initiate_call": false,
        "can_rejoin": true,
        "is_ringing": false,
        "is_ongoing": true,
        "expect_incoming_call": false,
        "can_join": true,
        "can_join_video": true,
        "can_join_call": true,
        "can_join_audio": true,
        "allow_video": true,
        "allow_call": true,
        "video_active": true,
        "call_active": true,
        "slot_status": "active",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": true,
                "enabled": true,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": true,
                "enabled": true,
                "icon": "call"
            }
        ],
        "session_message": "Session is ongoing.",
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
        "histories": [
            {
                "id": 445,
                "booking_id": 383,
                "action": "session_connected",
                "old_status": "confirmed",
                "new_status": "confirmed",
                "performed_by": null,
                "performed_by_type": "system",
                "reason": "Both customer and practitioner connected to Agora channel. Official session timer started.",
                "metadata": {
                    "channel_name": "consultation_383_att1_b5def647",
                    "customer_joined_at": "2026-11-19 12:14:15",
                    "astrologer_joined_at": "2026-11-19T06:44:15.000000Z",
                    "session_start_time": "2026-11-19 12:14:15"
                },
                "created_at": "2026-11-19T06:44:15.000000Z",
                "updated_at": "2026-11-19T06:44:15.000000Z"
            },
            "... (3 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 114,
                "booking_id": 383,
                "attempt_number": 1,
                "channel_name": "consultation_383_att1_b5def647",
                "call_type": "video",
                "status": "connected",
                "initiated_at": "2026-11-19T06:44:00.000000Z",
                "accepted_at": "2026-11-19T06:44:15.000000Z",
                "customer_joined_at": null,
                "astrologer_joined_at": "2026-11-19T06:44:15.000000Z",
                "connected_at": "2026-11-19T06:44:15.000000Z",
                "ended_at": null,
                "duration_seconds": 0,
                "end_reason": null,
                "agora_events": null,
                "created_at": "2026-11-19T06:44:00.000000Z",
                "updated_at": "2026-11-19T06:44:15.000000Z"
            }
        ]
    }
}
```

Agora credentials for re-joining: **`data.agora`** — includes `tokenExpiresAt` and `session_end_at`.

**details: in progress (astrologer)** — `POST /api/getAppointmentDetails` (Astrologer JWT, server time 2026-11-19 12:14:15) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 383,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "confirmed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 12:14:15",
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": "agora_video",
        "channel_name": "consultation_383_att1_b5def647",
        "call_initiated_at": "2026-11-19 12:14:00",
        "call_accepted_at": "2026-11-19 12:14:15",
        "customer_joined_at": "2026-11-19 12:14:15",
        "astrologer_joined_at": "2026-11-19 12:14:15",
        "call_attempts_count": 1,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": null,
        "commission_amount": null,
        "astrologer_earning": null,
        "settlement_status": "pending",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:44:15.000000Z",
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_383_att1_b5def647",
            "token": "<agora_rtc_token>",
            "uid": 500111,
            "tokenExpiresAt": 1795071300,
            "session_end_at": "2026-11-19 12:24:00"
        },
        "astrologerName": "Expert Name",
        "astrologer_name": "Expert Name",
        "astrologerProfileImage": "<image_url>",
        "astrologer_profile_image": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "booking_status": "in_progress",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": true,
        "is_slot_active": true,
        "availability_state": "ongoing",
        "can_initiate_call": false,
        "can_rejoin": true,
        "is_ringing": false,
        "is_ongoing": true,
        "expect_incoming_call": false,
        "can_join": true,
        "can_join_video": true,
        "can_join_call": true,
        "can_join_audio": true,
        "allow_video": true,
        "allow_call": true,
        "video_active": true,
        "call_active": true,
        "slot_status": "active",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": true,
                "enabled": true,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": true,
                "enabled": true,
                "icon": "call"
            }
        ],
        "session_message": "Session is ongoing.",
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
        "histories": [
            {
                "id": 445,
                "booking_id": 383,
                "action": "session_connected",
                "old_status": "confirmed",
                "new_status": "confirmed",
                "performed_by": null,
                "performed_by_type": "system",
                "reason": "Both customer and practitioner connected to Agora channel. Official session timer started.",
                "metadata": {
                    "channel_name": "consultation_383_att1_b5def647",
                    "customer_joined_at": "2026-11-19 12:14:15",
                    "astrologer_joined_at": "2026-11-19T06:44:15.000000Z",
                    "session_start_time": "2026-11-19 12:14:15"
                },
                "created_at": "2026-11-19T06:44:15.000000Z",
                "updated_at": "2026-11-19T06:44:15.000000Z"
            },
            "... (3 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 114,
                "booking_id": 383,
                "attempt_number": 1,
                "channel_name": "consultation_383_att1_b5def647",
                "call_type": "video",
                "status": "connected",
                "initiated_at": "2026-11-19T06:44:00.000000Z",
                "accepted_at": "2026-11-19T06:44:15.000000Z",
                "customer_joined_at": null,
                "astrologer_joined_at": "2026-11-19T06:44:15.000000Z",
                "connected_at": "2026-11-19T06:44:15.000000Z",
                "ended_at": null,
                "duration_seconds": 0,
                "end_reason": null,
                "agora_events": null,
                "created_at": "2026-11-19T06:44:00.000000Z",
                "updated_at": "2026-11-19T06:44:15.000000Z"
            }
        ]
    }
}
```


---

## 5. Scenario: disconnected session eligible for rejoin

**leave: customer (leaveScheduledSession)** — `POST /api/leaveScheduledSession` (Customer JWT, server time 2026-11-19 12:17:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383,
    "reason": "network_lost"
}
```
Response:
```json
{
    "status": 200,
    "message": "You left the session. It stays active until the scheduled end time and can be rejoined.",
    "data": {
        "id": 383,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "confirmed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 12:14:15",
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": "agora_video",
        "channel_name": "consultation_383_att1_b5def647",
        "call_initiated_at": "2026-11-19 12:14:00",
        "call_accepted_at": "2026-11-19 12:14:15",
        "customer_joined_at": null,
        "astrologer_joined_at": "2026-11-19 12:14:15",
        "call_attempts_count": 1,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": null,
        "commission_amount": null,
        "astrologer_earning": null,
        "settlement_status": "pending",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:47:00.000000Z",
        "booking_status": "in_progress",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": true,
        "is_slot_active": true,
        "availability_state": "ongoing",
        "can_initiate_call": false,
        "can_rejoin": true,
        "is_ringing": false,
        "is_ongoing": true,
        "expect_incoming_call": false,
        "can_join": true,
        "can_join_video": true,
        "can_join_call": true,
        "can_join_audio": true,
        "allow_video": true,
        "allow_call": true,
        "video_active": true,
        "call_active": true,
        "slot_status": "active",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": true,
                "enabled": true,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": true,
                "enabled": true,
                "icon": "call"
            }
        ],
        "session_message": "Session is ongoing.",
        "astrologer_name": "Expert Name",
        "astrologerName": "Expert Name",
        "astrologer_profile_image": "<image_url>",
        "astrologerProfileImage": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>"
    }
}
```

**leave: astrologer (endScheduledSession mode=leave)** — `POST /api/endScheduledSession` (Astrologer JWT, server time 2026-11-19 12:17:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383,
    "mode": "leave",
    "reason": "app_closed"
}
```
Response:
```json
{
    "status": 200,
    "message": "You left the session. It stays active until the scheduled end time and can be rejoined.",
    "data": {
        "id": 383,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "confirmed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 12:14:15",
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": "agora_video",
        "channel_name": "consultation_383_att1_b5def647",
        "call_initiated_at": "2026-11-19 12:14:00",
        "call_accepted_at": "2026-11-19 12:14:15",
        "customer_joined_at": null,
        "astrologer_joined_at": null,
        "call_attempts_count": 1,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": null,
        "commission_amount": null,
        "astrologer_earning": null,
        "settlement_status": "pending",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:47:00.000000Z",
        "booking_status": "in_progress",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": true,
        "is_slot_active": true,
        "availability_state": "ongoing",
        "can_initiate_call": false,
        "can_rejoin": true,
        "is_ringing": false,
        "is_ongoing": true,
        "expect_incoming_call": false,
        "can_join": true,
        "can_join_video": true,
        "can_join_call": true,
        "can_join_audio": true,
        "allow_video": true,
        "allow_call": true,
        "video_active": true,
        "call_active": true,
        "slot_status": "active",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": true,
                "enabled": true,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": true,
                "enabled": true,
                "icon": "call"
            }
        ],
        "session_message": "Session is ongoing.",
        "astrologer_name": "Expert Name",
        "astrologerName": "Expert Name",
        "astrologer_profile_image": "<image_url>",
        "astrologerProfileImage": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>"
    }
}
```

**details: 3 disconnected, rejoin allowed** — `POST /api/getAppointmentDetails` (Customer JWT, server time 2026-11-19 12:17:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 383,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "confirmed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 12:14:15",
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": "agora_video",
        "channel_name": "consultation_383_att1_b5def647",
        "call_initiated_at": "2026-11-19 12:14:00",
        "call_accepted_at": "2026-11-19 12:14:15",
        "customer_joined_at": null,
        "astrologer_joined_at": null,
        "call_attempts_count": 1,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": null,
        "commission_amount": null,
        "astrologer_earning": null,
        "settlement_status": "pending",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:47:00.000000Z",
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_383_att1_b5def647",
            "token": "<agora_rtc_token>",
            "uid": 196,
            "tokenExpiresAt": 1795071300,
            "session_end_at": "2026-11-19 12:24:00"
        },
        "astrologerName": "Expert Name",
        "astrologer_name": "Expert Name",
        "astrologerProfileImage": "<image_url>",
        "astrologer_profile_image": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "booking_status": "in_progress",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": true,
        "is_slot_active": true,
        "availability_state": "ongoing",
        "can_initiate_call": false,
        "can_rejoin": true,
        "is_ringing": false,
        "is_ongoing": true,
        "expect_incoming_call": false,
        "can_join": true,
        "can_join_video": true,
        "can_join_call": true,
        "can_join_audio": true,
        "allow_video": true,
        "allow_call": true,
        "video_active": true,
        "call_active": true,
        "slot_status": "active",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": true,
                "enabled": true,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": true,
                "enabled": true,
                "icon": "call"
            }
        ],
        "session_message": "Session is ongoing.",
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
        "histories": [
            {
                "id": 447,
                "booking_id": 383,
                "action": "participant_left",
                "old_status": "confirmed",
                "new_status": "confirmed",
                "performed_by": 111,
                "performed_by_type": "astrologer",
                "reason": "Astrologer left the session (app_closed). The session stays active until the slot end and can be rejoined.",
                "metadata": {
                    "reason": "app_closed",
                    "slot_end": "2026-11-19 12:24:00"
                },
                "created_at": "2026-11-19T06:47:00.000000Z",
                "updated_at": "2026-11-19T06:47:00.000000Z"
            },
            "... (5 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 114,
                "booking_id": 383,
                "attempt_number": 1,
                "channel_name": "consultation_383_att1_b5def647",
                "call_type": "video",
                "status": "connected",
                "initiated_at": "2026-11-19T06:44:00.000000Z",
                "accepted_at": "2026-11-19T06:44:15.000000Z",
                "customer_joined_at": null,
                "astrologer_joined_at": "2026-11-19T06:44:15.000000Z",
                "connected_at": "2026-11-19T06:44:15.000000Z",
                "ended_at": null,
                "duration_seconds": 0,
                "end_reason": null,
                "agora_events": null,
                "created_at": "2026-11-19T06:44:00.000000Z",
                "updated_at": "2026-11-19T06:44:15.000000Z"
            }
        ]
    }
}
```

**initiate: while in progress** — `POST /api/initiateScheduledSession` (Customer JWT, server time 2026-11-19 12:17:00) → **HTTP 400**

Request:
```json
{
    "booking_id": 383,
    "call_type": "video"
}
```
Response:
```json
{
    "status": 400,
    "message": "Session is already in progress."
}
```

**join: customer rejoins** — `POST /api/joinScheduledSession` (Customer JWT, server time 2026-11-19 12:18:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383,
    "participant": "customer"
}
```
Response:
```json
{
    "status": 200,
    "message": "Waiting for peer to join media channel.",
    "data": {
        "booking_id": 383,
        "participant": "customer",
        "is_connected": false,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 12:14:15",
        "customer_joined": true,
        "astrologer_joined": false
    }
}
```

**join: astrologer rejoins** — `POST /api/joinScheduledSession` (Astrologer JWT, server time 2026-11-19 12:18:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383,
    "participant": "astrologer"
}
```
Response:
```json
{
    "status": 200,
    "message": "Session is fully connected and ongoing.",
    "data": {
        "booking_id": 383,
        "participant": "astrologer",
        "is_connected": true,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 12:14:15",
        "customer_joined": true,
        "astrologer_joined": true
    }
}
```


---

## 6. Scenario: explicit End Session (existing rule, unchanged)

**end: explicit End by astrologer** — `POST /api/endScheduledSession` (JWT of a different astrologer, server time 2026-11-19 12:20:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 385,
    "reason": "astrologer_ended"
}
```
Response:
```json
{
    "status": 200,
    "message": "Appointment session completed and settled successfully.",
    "data": {
        "id": 385,
        "user_id": 201,
        "astrologer_id": 108,
        "consultation_service_id": 1,
        "is_reiki": 1,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "completed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "completed",
        "session_start_time": "2026-11-19 12:15:00",
        "session_end_time": "2026-11-19 12:20:00",
        "actual_duration": 5,
        "session_channel": "agora_call",
        "channel_name": "consultation_385_att1_6d758331",
        "call_initiated_at": "2026-11-19 12:15:00",
        "call_accepted_at": "2026-11-19 12:15:00",
        "customer_joined_at": "2026-11-19 12:15:00",
        "astrologer_joined_at": "2026-11-19 12:15:00",
        "call_attempts_count": 1,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": "30.00",
        "commission_amount": "300.00",
        "astrologer_earning": "700.00",
        "settlement_status": "settled",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:50:00.000000Z",
        "booking_status": "completed",
        "service_name": "Child Birth Healing",
        "images": [
            "<image_url>"
        ],
        "is_session_active": false,
        "is_slot_active": false,
        "availability_state": "completed",
        "can_initiate_call": false,
        "can_rejoin": false,
        "is_ringing": false,
        "is_ongoing": false,
        "expect_incoming_call": false,
        "can_join": false,
        "can_join_video": false,
        "can_join_call": false,
        "can_join_audio": false,
        "allow_video": false,
        "allow_call": false,
        "video_active": false,
        "call_active": false,
        "slot_status": "completed",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": false,
                "enabled": false,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": false,
                "enabled": false,
                "icon": "call"
            }
        ],
        "session_message": "Appointment session completed.",
        "astrologer_name": "Other Expert",
        "astrologerName": "Other Expert",
        "astrologer_profile_image": "<image_url>",
        "astrologerProfileImage": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 108,
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>"
    }
}
```

**details: 4 after explicit End** — `POST /api/getAppointmentDetails` (JWT of a different customer, server time 2026-11-19 12:20:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 385
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 385,
        "user_id": 201,
        "astrologer_id": 108,
        "consultation_service_id": 1,
        "is_reiki": 1,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "completed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "completed",
        "session_start_time": "2026-11-19 12:15:00",
        "session_end_time": "2026-11-19 12:20:00",
        "actual_duration": 5,
        "session_channel": "agora_call",
        "channel_name": "consultation_385_att1_6d758331",
        "call_initiated_at": "2026-11-19 12:15:00",
        "call_accepted_at": "2026-11-19 12:15:00",
        "customer_joined_at": "2026-11-19 12:15:00",
        "astrologer_joined_at": "2026-11-19 12:15:00",
        "call_attempts_count": 1,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": "30.00",
        "commission_amount": "300.00",
        "astrologer_earning": "700.00",
        "settlement_status": "settled",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:50:00.000000Z",
        "agora": null,
        "astrologerName": "Other Expert",
        "astrologer_name": "Other Expert",
        "astrologerProfileImage": "<image_url>",
        "astrologer_profile_image": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 108,
        "booking_status": "completed",
        "service_name": "Child Birth Healing",
        "images": [
            "<image_url>"
        ],
        "is_session_active": false,
        "is_slot_active": false,
        "availability_state": "completed",
        "can_initiate_call": false,
        "can_rejoin": false,
        "is_ringing": false,
        "is_ongoing": false,
        "expect_incoming_call": false,
        "can_join": false,
        "can_join_video": false,
        "can_join_call": false,
        "can_join_audio": false,
        "allow_video": false,
        "allow_call": false,
        "video_active": false,
        "call_active": false,
        "slot_status": "completed",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": false,
                "enabled": false,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": false,
                "enabled": false,
                "icon": "call"
            }
        ],
        "session_message": "Appointment session completed.",
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
        "histories": [
            {
                "id": 451,
                "booking_id": 385,
                "action": "session_completed",
                "old_status": "completed",
                "new_status": "completed",
                "performed_by": 193,
                "performed_by_type": "astrologer",
                "reason": "Session completed. Actual duration: 5 mins. Settled ₹700",
                "metadata": {
                    "actual_duration": 5,
                    "session_start_time": "2026-11-19 12:15:00",
                    "session_end_time": "2026-11-19 12:20:00",
                    "astrologer_earning": 700,
                    "commission_amount": 300,
                    "notes": null,
                    "reason": "astrologer_ended"
                },
                "created_at": "2026-11-19T06:50:00.000000Z",
                "updated_at": "2026-11-19T06:50:00.000000Z"
            },
            "... (4 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 115,
                "booking_id": 385,
                "attempt_number": 1,
                "channel_name": "consultation_385_att1_6d758331",
                "call_type": "audio",
                "status": "ended",
                "initiated_at": "2026-11-19T06:45:00.000000Z",
                "accepted_at": "2026-11-19T06:45:00.000000Z",
                "customer_joined_at": null,
                "astrologer_joined_at": "2026-11-19T06:45:00.000000Z",
                "connected_at": "2026-11-19T06:45:00.000000Z",
                "ended_at": "2026-11-19T06:50:00.000000Z",
                "duration_seconds": 300,
                "end_reason": "astrologer_ended",
                "agora_events": null,
                "created_at": "2026-11-19T06:45:00.000000Z",
                "updated_at": "2026-11-19T06:50:00.000000Z"
            }
        ]
    }
}
```

**join: after explicit End** — `POST /api/joinScheduledSession` (JWT of a different customer, server time 2026-11-19 12:20:00) → **HTTP 400**

Request:
```json
{
    "booking_id": 385,
    "participant": "customer"
}
```
Response:
```json
{
    "status": 400,
    "message": "This session has ended and can no longer be joined.",
    "session_message": "Appointment session completed.",
    "availability_state": "completed",
    "booking_status": "completed",
    "can_rejoin": false,
    "slot_start_datetime": "2026-11-19 12:14:00",
    "slot_end_datetime": "2026-11-19 12:24:00"
}
```

**end: repeat after completion** — `POST /api/endScheduledSession` (JWT of a different customer, server time 2026-11-19 12:20:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 385
}
```
Response:
```json
{
    "status": 200,
    "message": "Appointment session already completed.",
    "data": {
        "id": 385,
        "user_id": 201,
        "astrologer_id": 108,
        "consultation_service_id": 1,
        "is_reiki": 1,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "completed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "completed",
        "session_start_time": "2026-11-19 12:15:00",
        "session_end_time": "2026-11-19 12:20:00",
        "actual_duration": 5,
        "session_channel": "agora_call",
        "channel_name": "consultation_385_att1_6d758331",
        "call_initiated_at": "2026-11-19 12:15:00",
        "call_accepted_at": "2026-11-19 12:15:00",
        "customer_joined_at": "2026-11-19 12:15:00",
        "astrologer_joined_at": "2026-11-19 12:15:00",
        "call_attempts_count": 1,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": "30.00",
        "commission_amount": "300.00",
        "astrologer_earning": "700.00",
        "settlement_status": "settled",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:50:00.000000Z",
        "booking_status": "completed",
        "service_name": "Child Birth Healing",
        "images": [
            "<image_url>"
        ],
        "is_session_active": false,
        "is_slot_active": false,
        "availability_state": "completed",
        "can_initiate_call": false,
        "can_rejoin": false,
        "is_ringing": false,
        "is_ongoing": false,
        "expect_incoming_call": false,
        "can_join": false,
        "can_join_video": false,
        "can_join_call": false,
        "can_join_audio": false,
        "allow_video": false,
        "allow_call": false,
        "video_active": false,
        "call_active": false,
        "slot_status": "completed",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": false,
                "enabled": false,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": false,
                "enabled": false,
                "icon": "call"
            }
        ],
        "session_message": "Appointment session completed.",
        "astrologer_name": "Other Expert",
        "astrologerName": "Other Expert",
        "astrologer_profile_image": "<image_url>",
        "astrologerProfileImage": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 108,
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>"
    }
}
```


---

## 7. Scenario: after slot end — COMPLETED

**details: 5 after slot end: COMPLETED** — `POST /api/getAppointmentDetails` (Customer JWT, server time 2026-11-19 12:24:05) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 383,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "completed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "completed",
        "session_start_time": "2026-11-19 12:14:15",
        "session_end_time": "2026-11-19 12:24:00",
        "actual_duration": 9,
        "session_channel": "agora_video",
        "channel_name": "consultation_383_att1_b5def647",
        "call_initiated_at": "2026-11-19 12:14:00",
        "call_accepted_at": "2026-11-19 12:14:15",
        "customer_joined_at": "2026-11-19 12:18:00",
        "astrologer_joined_at": "2026-11-19 12:18:00",
        "call_attempts_count": 1,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": "30.00",
        "commission_amount": "300.00",
        "astrologer_earning": "700.00",
        "settlement_status": "settled",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:54:05.000000Z",
        "agora": null,
        "astrologerName": "Expert Name",
        "astrologer_name": "Expert Name",
        "astrologerProfileImage": "<image_url>",
        "astrologer_profile_image": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "booking_status": "completed",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": false,
        "is_slot_active": false,
        "availability_state": "completed",
        "can_initiate_call": false,
        "can_rejoin": false,
        "is_ringing": false,
        "is_ongoing": false,
        "expect_incoming_call": false,
        "can_join": false,
        "can_join_video": false,
        "can_join_call": false,
        "can_join_audio": false,
        "allow_video": false,
        "allow_call": false,
        "video_active": false,
        "call_active": false,
        "slot_status": "completed",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": false,
                "enabled": false,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": false,
                "enabled": false,
                "icon": "call"
            }
        ],
        "session_message": "Appointment session completed.",
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
        "histories": [
            {
                "id": 452,
                "booking_id": 383,
                "action": "session_completed",
                "old_status": "completed",
                "new_status": "completed",
                "performed_by": null,
                "performed_by_type": "system",
                "reason": "Session completed. Actual duration: 9 mins. Settled ₹700",
                "metadata": {
                    "actual_duration": 9,
                    "session_start_time": "2026-11-19 12:14:15",
                    "session_end_time": "2026-11-19 12:24:00",
                    "astrologer_earning": 700,
                    "commission_amount": 300,
                    "notes": null,
                    "reason": "slot_end"
                },
                "created_at": "2026-11-19T06:54:05.000000Z",
                "updated_at": "2026-11-19T06:54:05.000000Z"
            },
            "... (6 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 114,
                "booking_id": 383,
                "attempt_number": 1,
                "channel_name": "consultation_383_att1_b5def647",
                "call_type": "video",
                "status": "ended",
                "initiated_at": "2026-11-19T06:44:00.000000Z",
                "accepted_at": "2026-11-19T06:44:15.000000Z",
                "customer_joined_at": null,
                "astrologer_joined_at": "2026-11-19T06:44:15.000000Z",
                "connected_at": "2026-11-19T06:44:15.000000Z",
                "ended_at": "2026-11-19T06:54:00.000000Z",
                "duration_seconds": 585,
                "end_reason": "slot_end",
                "agora_events": null,
                "created_at": "2026-11-19T06:44:00.000000Z",
                "updated_at": "2026-11-19T06:54:05.000000Z"
            }
        ]
    }
}
```

**details: completed (astrologer)** — `POST /api/getAppointmentDetails` (Astrologer JWT, server time 2026-11-19 12:24:05) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 383,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "completed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "completed",
        "session_start_time": "2026-11-19 12:14:15",
        "session_end_time": "2026-11-19 12:24:00",
        "actual_duration": 9,
        "session_channel": "agora_video",
        "channel_name": "consultation_383_att1_b5def647",
        "call_initiated_at": "2026-11-19 12:14:00",
        "call_accepted_at": "2026-11-19 12:14:15",
        "customer_joined_at": "2026-11-19 12:18:00",
        "astrologer_joined_at": "2026-11-19 12:18:00",
        "call_attempts_count": 1,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": "30.00",
        "commission_amount": "300.00",
        "astrologer_earning": "700.00",
        "settlement_status": "settled",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:54:05.000000Z",
        "agora": null,
        "astrologerName": "Expert Name",
        "astrologer_name": "Expert Name",
        "astrologerProfileImage": "<image_url>",
        "astrologer_profile_image": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "booking_status": "completed",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": false,
        "is_slot_active": false,
        "availability_state": "completed",
        "can_initiate_call": false,
        "can_rejoin": false,
        "is_ringing": false,
        "is_ongoing": false,
        "expect_incoming_call": false,
        "can_join": false,
        "can_join_video": false,
        "can_join_call": false,
        "can_join_audio": false,
        "allow_video": false,
        "allow_call": false,
        "video_active": false,
        "call_active": false,
        "slot_status": "completed",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": false,
                "enabled": false,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": false,
                "enabled": false,
                "icon": "call"
            }
        ],
        "session_message": "Appointment session completed.",
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
        "histories": [
            {
                "id": 452,
                "booking_id": 383,
                "action": "session_completed",
                "old_status": "completed",
                "new_status": "completed",
                "performed_by": null,
                "performed_by_type": "system",
                "reason": "Session completed. Actual duration: 9 mins. Settled ₹700",
                "metadata": {
                    "actual_duration": 9,
                    "session_start_time": "2026-11-19 12:14:15",
                    "session_end_time": "2026-11-19 12:24:00",
                    "astrologer_earning": 700,
                    "commission_amount": 300,
                    "notes": null,
                    "reason": "slot_end"
                },
                "created_at": "2026-11-19T06:54:05.000000Z",
                "updated_at": "2026-11-19T06:54:05.000000Z"
            },
            "... (6 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 114,
                "booking_id": 383,
                "attempt_number": 1,
                "channel_name": "consultation_383_att1_b5def647",
                "call_type": "video",
                "status": "ended",
                "initiated_at": "2026-11-19T06:44:00.000000Z",
                "accepted_at": "2026-11-19T06:44:15.000000Z",
                "customer_joined_at": null,
                "astrologer_joined_at": "2026-11-19T06:44:15.000000Z",
                "connected_at": "2026-11-19T06:44:15.000000Z",
                "ended_at": "2026-11-19T06:54:00.000000Z",
                "duration_seconds": 585,
                "end_reason": "slot_end",
                "agora_events": null,
                "created_at": "2026-11-19T06:44:00.000000Z",
                "updated_at": "2026-11-19T06:54:05.000000Z"
            }
        ]
    }
}
```

**join: after slot end (completed)** — `POST /api/joinScheduledSession` (Customer JWT, server time 2026-11-19 12:24:05) → **HTTP 400**

Request:
```json
{
    "booking_id": 383,
    "participant": "customer"
}
```
Response:
```json
{
    "status": 400,
    "message": "This session has ended and can no longer be joined.",
    "session_message": "Appointment session completed.",
    "availability_state": "completed",
    "booking_status": "completed",
    "can_rejoin": false,
    "slot_start_datetime": "2026-11-19 12:14:00",
    "slot_end_datetime": "2026-11-19 12:24:00"
}
```

**initiate: after slot end (completed)** — `POST /api/initiateScheduledSession` (Customer JWT, server time 2026-11-19 12:24:05) → **HTTP 400**

Request:
```json
{
    "booking_id": 383,
    "call_type": "audio"
}
```
Response:
```json
{
    "status": 400,
    "message": "Cannot initiate call: Booking status is completed. Only confirmed appointments can be called."
}
```

**leave: after completion** — `POST /api/leaveScheduledSession` (Customer JWT, server time 2026-11-19 12:24:05) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Appointment session already completed.",
    "data": {
        "id": 383,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "completed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "completed",
        "session_start_time": "2026-11-19 12:14:15",
        "session_end_time": "2026-11-19 12:24:00",
        "actual_duration": 9,
        "session_channel": "agora_video",
        "channel_name": "consultation_383_att1_b5def647",
        "call_initiated_at": "2026-11-19 12:14:00",
        "call_accepted_at": "2026-11-19 12:14:15",
        "customer_joined_at": "2026-11-19 12:18:00",
        "astrologer_joined_at": "2026-11-19 12:18:00",
        "call_attempts_count": 1,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": "30.00",
        "commission_amount": "300.00",
        "astrologer_earning": "700.00",
        "settlement_status": "settled",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:54:05.000000Z",
        "booking_status": "completed",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": false,
        "is_slot_active": false,
        "availability_state": "completed",
        "can_initiate_call": false,
        "can_rejoin": false,
        "is_ringing": false,
        "is_ongoing": false,
        "expect_incoming_call": false,
        "can_join": false,
        "can_join_video": false,
        "can_join_call": false,
        "can_join_audio": false,
        "allow_video": false,
        "allow_call": false,
        "video_active": false,
        "call_active": false,
        "slot_status": "completed",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": false,
                "enabled": false,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": false,
                "enabled": false,
                "icon": "call"
            }
        ],
        "session_message": "Appointment session completed.",
        "astrologer_name": "Expert Name",
        "astrologerName": "Expert Name",
        "astrologer_profile_image": "<image_url>",
        "astrologerProfileImage": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>"
    }
}
```

**availability: after slot end (completed)** — `POST /api/getSessionAvailability` (Customer JWT, server time 2026-11-19 12:24:05) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Session availability retrieved successfully.",
    "data": {
        "booking_id": 383,
        "service_name": "Palmistry",
        "is_reiki": 0,
        "booking_status": "completed",
        "practitioner_acceptance": "accepted",
        "session_status": "completed",
        "scheduled_start_time": "2026-11-19 12:14:00",
        "scheduled_end_time": "2026-11-19 12:24:00",
        "session_duration": 10,
        "availability_state": "completed",
        "can_initiate_call": false,
        "is_ringing": false,
        "is_ongoing": false,
        "expect_incoming_call": false,
        "seconds_until_window_opens": 0,
        "seconds_until_window_expires": 0,
        "early_join_minutes": 0,
        "late_grace_minutes": 0,
        "ringing_timeout_seconds": 60,
        "call_attempts_count": 1,
        "max_call_attempts": 5,
        "permitted_call_types": [
            "audio",
            "video"
        ],
        "session_message": "Appointment session completed."
    }
}
```


---

## 8. Scenario: after slot end — MISSED (never connected)

**details: 6 after slot end: MISSED** — `POST /api/getAppointmentDetails` (JWT of a different customer, server time 2026-11-19 12:24:05) → **HTTP 200**

Request:
```json
{
    "booking_id": 384
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 384,
        "user_id": 201,
        "astrologer_id": 108,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "confirmed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "missed",
        "session_start_time": null,
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": null,
        "channel_name": "consultation_session_384",
        "call_initiated_at": null,
        "call_accepted_at": null,
        "customer_joined_at": null,
        "astrologer_joined_at": null,
        "call_attempts_count": 0,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": null,
        "commission_amount": null,
        "astrologer_earning": null,
        "settlement_status": "pending",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:54:05.000000Z",
        "agora": null,
        "astrologerName": "Other Expert",
        "astrologer_name": "Other Expert",
        "astrologerProfileImage": "<image_url>",
        "astrologer_profile_image": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 108,
        "booking_status": "missed",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": false,
        "is_slot_active": false,
        "availability_state": "missed",
        "can_initiate_call": false,
        "can_rejoin": false,
        "is_ringing": false,
        "is_ongoing": false,
        "expect_incoming_call": false,
        "can_join": false,
        "can_join_video": false,
        "can_join_call": false,
        "can_join_audio": false,
        "allow_video": false,
        "allow_call": false,
        "video_active": false,
        "call_active": false,
        "slot_status": "missed",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": false,
                "enabled": false,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": false,
                "enabled": false,
                "icon": "call"
            }
        ],
        "session_message": "Appointment session was missed.",
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
        "histories": [
            {
                "id": 453,
                "booking_id": 384,
                "action": "missed",
                "old_status": "confirmed",
                "new_status": "confirmed",
                "performed_by": null,
                "performed_by_type": "system",
                "reason": "Appointment marked missed: the session was not connected before the slot ended.",
                "metadata": null,
                "created_at": "2026-11-19T06:54:05.000000Z",
                "updated_at": "2026-11-19T06:54:05.000000Z"
            }
        ],
        "call_attempts": []
    }
}
```

**join: after slot end (missed)** — `POST /api/joinScheduledSession` (JWT of a different customer, server time 2026-11-19 12:24:05) → **HTTP 400**

Request:
```json
{
    "booking_id": 384,
    "participant": "customer"
}
```
Response:
```json
{
    "status": 400,
    "message": "The scheduled slot has ended. This session can no longer be joined.",
    "session_message": "Appointment session was missed.",
    "availability_state": "missed",
    "booking_status": "missed",
    "can_rejoin": false,
    "slot_start_datetime": "2026-11-19 12:14:00",
    "slot_end_datetime": "2026-11-19 12:24:00"
}
```

**initiate: after slot end (missed)** — `POST /api/initiateScheduledSession` (JWT of a different customer, server time 2026-11-19 12:24:05) → **HTTP 400**

Request:
```json
{
    "booking_id": 384,
    "call_type": "audio"
}
```
Response:
```json
{
    "status": 400,
    "message": "Appointment slot has expired. The scheduled session was missed.",
    "availability_state": "missed"
}
```


---

## 9. Scenario: unauthorized participant

**unauth: initiate by another customer** — `POST /api/initiateScheduledSession` (JWT of a different customer, server time 2026-11-19 12:21:00) → **HTTP 403**

Request:
```json
{
    "booking_id": 383,
    "call_type": "audio"
}
```
Response:
```json
{
    "status": 403,
    "message": "Unauthorized: You can only initiate calls for your own appointments."
}
```

**unauth: join as customer by another customer** — `POST /api/joinScheduledSession` (JWT of a different customer, server time 2026-11-19 12:21:00) → **HTTP 403**

Request:
```json
{
    "booking_id": 383,
    "participant": "customer"
}
```
Response:
```json
{
    "status": 403,
    "message": "Unauthorized: Invalid customer participant credentials."
}
```

**unauth: join as astrologer by another astrologer** — `POST /api/joinScheduledSession` (JWT of a different astrologer, server time 2026-11-19 12:21:00) → **HTTP 403**

Request:
```json
{
    "booking_id": 383,
    "participant": "astrologer"
}
```
Response:
```json
{
    "status": 403,
    "message": "Unauthorized: Invalid astrologer participant credentials."
}
```

**unauth: join without token** — `POST /api/joinScheduledSession` (no Authorization header, server time 2026-11-19 12:21:00) → **HTTP 401**

Request:
```json
{
    "booking_id": 383,
    "participant": "customer"
}
```
Response:
```json
{
    "status": 401,
    "message": "Authentication is required."
}
```

**unauth: leave by another customer** — `POST /api/leaveScheduledSession` (JWT of a different customer, server time 2026-11-19 12:21:00) → **HTTP 403**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 403,
    "message": "Unauthorized: You do not have permission to end this session."
}
```

**unauth: end by another customer** — `POST /api/endScheduledSession` (JWT of a different customer, server time 2026-11-19 12:21:00) → **HTTP 403**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 403,
    "message": "Unauthorized: You do not have permission to end this session."
}
```

**unauth: details by another customer** — `POST /api/getAppointmentDetails` (JWT of a different customer, server time 2026-11-19 12:21:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 383,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "12:14:00",
        "duration": 10,
        "end_time": "12:24:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "confirmed",
        "practitioner_acceptance": "accepted",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 12:14:15",
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": "agora_video",
        "channel_name": "consultation_383_att1_b5def647",
        "call_initiated_at": "2026-11-19 12:14:00",
        "call_accepted_at": "2026-11-19 12:14:15",
        "customer_joined_at": "2026-11-19 12:18:00",
        "astrologer_joined_at": "2026-11-19 12:18:00",
        "call_attempts_count": 1,
        "cancelled_by": null,
        "cancellation_reason": null,
        "cancelled_at": null,
        "refund_amount": "0.00",
        "refund_status": "not_applicable",
        "refund_method": null,
        "refund_txn_id": null,
        "commission_percentage": null,
        "commission_amount": null,
        "astrologer_earning": null,
        "settlement_status": "pending",
        "created_at": "2026-11-19T06:34:05.000000Z",
        "updated_at": "2026-11-19T06:48:00.000000Z",
        "agora": null,
        "astrologerName": "Expert Name",
        "astrologer_name": "Expert Name",
        "astrologerProfileImage": "<image_url>",
        "astrologer_profile_image": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "booking_status": "in_progress",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": true,
        "is_slot_active": true,
        "availability_state": "ongoing",
        "can_initiate_call": false,
        "can_rejoin": true,
        "is_ringing": false,
        "is_ongoing": true,
        "expect_incoming_call": false,
        "can_join": true,
        "can_join_video": true,
        "can_join_call": true,
        "can_join_audio": true,
        "allow_video": true,
        "allow_call": true,
        "video_active": true,
        "call_active": true,
        "slot_status": "active",
        "slot_start_datetime": "2026-11-19 12:14:00",
        "slot_end_datetime": "2026-11-19 12:24:00",
        "session_actions": [
            {
                "type": "video",
                "call_type": 11,
                "label": "Join Video Session",
                "title": "Join Video Session",
                "session_channel": "agora_video",
                "is_active": true,
                "enabled": true,
                "icon": "videocam"
            },
            {
                "type": "call",
                "call_type": 10,
                "label": "Join Call",
                "title": "Join Call",
                "session_channel": "agora_call",
                "is_active": true,
                "enabled": true,
                "icon": "call"
            }
        ],
        "session_message": "Session is ongoing.",
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
        "histories": [
            {
                "id": 447,
                "booking_id": 383,
                "action": "participant_left",
                "old_status": "confirmed",
                "new_status": "confirmed",
                "performed_by": 111,
                "performed_by_type": "astrologer",
                "reason": "Astrologer left the session (app_closed). The session stays active until the slot end and can be rejoined.",
                "metadata": {
                    "reason": "app_closed",
                    "slot_end": "2026-11-19 12:24:00"
                },
                "created_at": "2026-11-19T06:47:00.000000Z",
                "updated_at": "2026-11-19T06:47:00.000000Z"
            },
            "... (5 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 114,
                "booking_id": 383,
                "attempt_number": 1,
                "channel_name": "consultation_383_att1_b5def647",
                "call_type": "video",
                "status": "connected",
                "initiated_at": "2026-11-19T06:44:00.000000Z",
                "accepted_at": "2026-11-19T06:44:15.000000Z",
                "customer_joined_at": null,
                "astrologer_joined_at": "2026-11-19T06:44:15.000000Z",
                "connected_at": "2026-11-19T06:44:15.000000Z",
                "ended_at": null,
                "duration_seconds": 0,
                "end_reason": null,
                "agora_events": null,
                "created_at": "2026-11-19T06:44:00.000000Z",
                "updated_at": "2026-11-19T06:44:15.000000Z"
            }
        ]
    }
}
```

Note: ownership on `getAppointmentDetails` is log-only today, so the booking is returned, but **without** Agora credentials (`data.agora` is `null`).

**unauth: availability by another customer** — `POST /api/getSessionAvailability` (JWT of a different customer, server time 2026-11-19 12:21:00) → **HTTP 403**

Request:
```json
{
    "booking_id": 383
}
```
Response:
```json
{
    "status": 403,
    "message": "Unauthorized to access this session availability."
}
```

**unauth: incoming without token** — `POST /api/getIncomingScheduledCalls` (no Authorization header, server time 2026-11-19 12:21:00) → **HTTP 401**

Request:
```json
{}
```
Response:
```json
{
    "message": "Unauthenticated",
    "status": 401
}
```


---

## 10. Booking lists

Customer: `GET|POST /api/getCustomerAppointments` — params `filter` (alias `status`, `tab`): `all` (default) | `upcoming` | `pending` | `completed` | `missed` | `cancelled`; `is_reiki` 0/1; `page`, `limit` (default 15).
Astrologer: `POST /api/getPractitionerAppointments` — **`astrologer_id` required** (see last example); `filter` `all` | `pending` | `upcoming` | `completed` | `cancelled` | `missed` (rejected bookings are in `cancelled`); `is_reiki`; `page`, `limit`.
Each item is the booking object (same lifecycle fields as details, **without** `agora`). Reading a list also runs slot-end processing for its items.

**list: customer (filter=completed)** — `POST /api/getCustomerAppointments` (Customer JWT, server time 2026-11-19 12:24:05) → **HTTP 200**

Request:
```json
{
    "filter": "completed",
    "limit": 1
}
```
Response:
```json
{
    "status": 200,
    "message": "Customer appointments retrieved successfully.",
    "total": 1,
    "page": 1,
    "limit": 1,
    "data": [
        {
            "id": 383,
            "user_id": 196,
            "astrologer_id": 111,
            "consultation_service_id": 13,
            "is_reiki": 0,
            "booking_date": "2026-11-19",
            "booking_time": "12:14:00",
            "duration": 10,
            "end_time": "12:24:00",
            "amount": "1000.00",
            "gst": "180.00",
            "coupon_discount": "0.00",
            "total_amount": "1180.00",
            "coupon_code": null,
            "payment_method": "wallet",
            "payment_id": null,
            "payment_status": "paid",
            "status": "completed",
            "practitioner_acceptance": "accepted",
            "accepted_at": null,
            "rejection_reason": null,
            "session_status": "completed",
            "session_start_time": "2026-11-19 12:14:15",
            "session_end_time": "2026-11-19 12:24:00",
            "actual_duration": 9,
            "session_channel": "agora_video",
            "channel_name": "consultation_383_att1_b5def647",
            "call_initiated_at": "2026-11-19 12:14:00",
            "call_accepted_at": "2026-11-19 12:14:15",
            "customer_joined_at": "2026-11-19 12:18:00",
            "astrologer_joined_at": "2026-11-19 12:18:00",
            "call_attempts_count": 1,
            "cancelled_by": null,
            "cancellation_reason": null,
            "cancelled_at": null,
            "refund_amount": "0.00",
            "refund_status": "not_applicable",
            "refund_method": null,
            "refund_txn_id": null,
            "commission_percentage": "30.00",
            "commission_amount": "300.00",
            "astrologer_earning": "700.00",
            "settlement_status": "settled",
            "created_at": "2026-11-19T06:34:05.000000Z",
            "updated_at": "2026-11-19T06:54:05.000000Z",
            "astrologerName": "Expert Name",
            "astrologer_name": "Expert Name",
            "astrologerProfileImage": "<image_url>",
            "astrologer_profile_image": "<image_url>",
            "profileImage": "<image_url>",
            "profile_image": "<image_url>",
            "astrologerId": 111,
            "booking_status": "completed",
            "service_name": "Palmistry",
            "images": [
                "<image_url>"
            ],
            "is_session_active": false,
            "is_slot_active": false,
            "availability_state": "completed",
            "can_initiate_call": false,
            "can_rejoin": false,
            "is_ringing": false,
            "is_ongoing": false,
            "expect_incoming_call": false,
            "can_join": false,
            "can_join_video": false,
            "can_join_call": false,
            "can_join_audio": false,
            "allow_video": false,
            "allow_call": false,
            "video_active": false,
            "call_active": false,
            "slot_status": "completed",
            "slot_start_datetime": "2026-11-19 12:14:00",
            "slot_end_datetime": "2026-11-19 12:24:00",
            "session_actions": [
                {
                    "type": "video",
                    "call_type": 11,
                    "label": "Join Video Session",
                    "title": "Join Video Session",
                    "session_channel": "agora_video",
                    "is_active": false,
                    "enabled": false,
                    "icon": "videocam"
                },
                {
                    "type": "call",
                    "call_type": 10,
                    "label": "Join Call",
                    "title": "Join Call",
                    "session_channel": "agora_call",
                    "is_active": false,
                    "enabled": false,
                    "icon": "call"
                }
            ],
            "session_message": "Appointment session completed.",
            "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
            "histories": [
                {
                    "id": 452,
                    "booking_id": 383,
                    "action": "session_completed",
                    "old_status": "completed",
                    "new_status": "completed",
                    "performed_by": null,
                    "performed_by_type": "system",
                    "reason": "Session completed. Actual duration: 9 mins. Settled ₹700",
                    "metadata": {
                        "actual_duration": 9,
                        "session_start_time": "2026-11-19 12:14:15",
                        "session_end_time": "2026-11-19 12:24:00",
                        "astrologer_earning": 700,
                        "commission_amount": 300,
                        "notes": null,
                        "reason": "slot_end"
                    },
                    "created_at": "2026-11-19T06:54:05.000000Z",
                    "updated_at": "2026-11-19T06:54:05.000000Z"
                },
                "... (6 items in total, same shape)"
            ],
            "user": "<customer profile object>"
        }
    ],
    "recordList": "<same items as data>"
}
```

**list: customer (filter=missed)** — `POST /api/getCustomerAppointments` (JWT of a different customer, server time 2026-11-19 12:24:05) → **HTTP 200**

Request:
```json
{
    "filter": "missed",
    "limit": 1
}
```
Response:
```json
{
    "status": 200,
    "message": "Customer appointments retrieved successfully.",
    "total": 1,
    "page": 1,
    "limit": 1,
    "data": [
        {
            "id": 384,
            "user_id": 201,
            "astrologer_id": 108,
            "consultation_service_id": 13,
            "is_reiki": 0,
            "booking_date": "2026-11-19",
            "booking_time": "12:14:00",
            "duration": 10,
            "end_time": "12:24:00",
            "amount": "1000.00",
            "gst": "180.00",
            "coupon_discount": "0.00",
            "total_amount": "1180.00",
            "coupon_code": null,
            "payment_method": "wallet",
            "payment_id": null,
            "payment_status": "paid",
            "status": "confirmed",
            "practitioner_acceptance": "accepted",
            "accepted_at": null,
            "rejection_reason": null,
            "session_status": "missed",
            "session_start_time": null,
            "session_end_time": null,
            "actual_duration": null,
            "session_channel": null,
            "channel_name": null,
            "call_initiated_at": null,
            "call_accepted_at": null,
            "customer_joined_at": null,
            "astrologer_joined_at": null,
            "call_attempts_count": 0,
            "cancelled_by": null,
            "cancellation_reason": null,
            "cancelled_at": null,
            "refund_amount": "0.00",
            "refund_status": "not_applicable",
            "refund_method": null,
            "refund_txn_id": null,
            "commission_percentage": null,
            "commission_amount": null,
            "astrologer_earning": null,
            "settlement_status": "pending",
            "created_at": "2026-11-19T06:34:05.000000Z",
            "updated_at": "2026-11-19T06:54:05.000000Z",
            "astrologerName": "Other Expert",
            "astrologer_name": "Other Expert",
            "astrologerProfileImage": "<image_url>",
            "astrologer_profile_image": "<image_url>",
            "profileImage": "<image_url>",
            "profile_image": "<image_url>",
            "astrologerId": 108,
            "booking_status": "missed",
            "service_name": "Palmistry",
            "images": [
                "<image_url>"
            ],
            "is_session_active": false,
            "is_slot_active": false,
            "availability_state": "missed",
            "can_initiate_call": false,
            "can_rejoin": false,
            "is_ringing": false,
            "is_ongoing": false,
            "expect_incoming_call": false,
            "can_join": false,
            "can_join_video": false,
            "can_join_call": false,
            "can_join_audio": false,
            "allow_video": false,
            "allow_call": false,
            "video_active": false,
            "call_active": false,
            "slot_status": "missed",
            "slot_start_datetime": "2026-11-19 12:14:00",
            "slot_end_datetime": "2026-11-19 12:24:00",
            "session_actions": [
                {
                    "type": "video",
                    "call_type": 11,
                    "label": "Join Video Session",
                    "title": "Join Video Session",
                    "session_channel": "agora_video",
                    "is_active": false,
                    "enabled": false,
                    "icon": "videocam"
                },
                {
                    "type": "call",
                    "call_type": 10,
                    "label": "Join Call",
                    "title": "Join Call",
                    "session_channel": "agora_call",
                    "is_active": false,
                    "enabled": false,
                    "icon": "call"
                }
            ],
            "session_message": "Appointment session was missed.",
            "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
            "histories": [
                {
                    "id": 453,
                    "booking_id": 384,
                    "action": "missed",
                    "old_status": "confirmed",
                    "new_status": "confirmed",
                    "performed_by": null,
                    "performed_by_type": "system",
                    "reason": "Appointment marked missed: the session was not connected before the slot ended.",
                    "metadata": null,
                    "created_at": "2026-11-19T06:54:05.000000Z",
                    "updated_at": "2026-11-19T06:54:05.000000Z"
                }
            ],
            "user": "<customer profile object>"
        }
    ],
    "recordList": "<same items as data>"
}
```

**list: astrologer (filter=completed)** — `POST /api/getPractitionerAppointments` (Astrologer JWT, server time 2026-11-19 12:24:05) → **HTTP 200**

Request:
```json
{
    "astrologer_id": 111,
    "filter": "completed",
    "limit": 1
}
```
Response:
```json
{
    "status": 200,
    "message": "Practitioner appointments retrieved successfully.",
    "total": 6,
    "page": 1,
    "limit": 1,
    "data": [
        {
            "id": 383,
            "user_id": 196,
            "astrologer_id": 111,
            "consultation_service_id": 13,
            "is_reiki": 0,
            "booking_date": "2026-11-19",
            "booking_time": "12:14:00",
            "duration": 10,
            "end_time": "12:24:00",
            "amount": "1000.00",
            "gst": "180.00",
            "coupon_discount": "0.00",
            "total_amount": "1180.00",
            "coupon_code": null,
            "payment_method": "wallet",
            "payment_id": null,
            "payment_status": "paid",
            "status": "completed",
            "practitioner_acceptance": "accepted",
            "accepted_at": null,
            "rejection_reason": null,
            "session_status": "completed",
            "session_start_time": "2026-11-19 12:14:15",
            "session_end_time": "2026-11-19 12:24:00",
            "actual_duration": 9,
            "session_channel": "agora_video",
            "channel_name": "consultation_383_att1_b5def647",
            "call_initiated_at": "2026-11-19 12:14:00",
            "call_accepted_at": "2026-11-19 12:14:15",
            "customer_joined_at": "2026-11-19 12:18:00",
            "astrologer_joined_at": "2026-11-19 12:18:00",
            "call_attempts_count": 1,
            "cancelled_by": null,
            "cancellation_reason": null,
            "cancelled_at": null,
            "refund_amount": "0.00",
            "refund_status": "not_applicable",
            "refund_method": null,
            "refund_txn_id": null,
            "commission_percentage": "30.00",
            "commission_amount": "300.00",
            "astrologer_earning": "700.00",
            "settlement_status": "settled",
            "created_at": "2026-11-19T06:34:05.000000Z",
            "updated_at": "2026-11-19T06:54:05.000000Z",
            "astrologerName": "Expert Name",
            "astrologer_name": "Expert Name",
            "astrologerProfileImage": "<image_url>",
            "astrologer_profile_image": "<image_url>",
            "profileImage": "<image_url>",
            "profile_image": "<image_url>",
            "astrologerId": 111,
            "booking_status": "completed",
            "service_name": "Palmistry",
            "images": [
                "<image_url>"
            ],
            "is_session_active": false,
            "is_slot_active": false,
            "availability_state": "completed",
            "can_initiate_call": false,
            "can_rejoin": false,
            "is_ringing": false,
            "is_ongoing": false,
            "expect_incoming_call": false,
            "can_join": false,
            "can_join_video": false,
            "can_join_call": false,
            "can_join_audio": false,
            "allow_video": false,
            "allow_call": false,
            "video_active": false,
            "call_active": false,
            "slot_status": "completed",
            "slot_start_datetime": "2026-11-19 12:14:00",
            "slot_end_datetime": "2026-11-19 12:24:00",
            "session_actions": [
                {
                    "type": "video",
                    "call_type": 11,
                    "label": "Join Video Session",
                    "title": "Join Video Session",
                    "session_channel": "agora_video",
                    "is_active": false,
                    "enabled": false,
                    "icon": "videocam"
                },
                {
                    "type": "call",
                    "call_type": 10,
                    "label": "Join Call",
                    "title": "Join Call",
                    "session_channel": "agora_call",
                    "is_active": false,
                    "enabled": false,
                    "icon": "call"
                }
            ],
            "session_message": "Appointment session completed.",
            "user": "<customer profile object>",
            "astrologer": "<astrologer profile object (public fields; identity/bank/contact fields hidden by this endpoint)>",
            "histories": [
                {
                    "id": 452,
                    "booking_id": 383,
                    "action": "session_completed",
                    "old_status": "completed",
                    "new_status": "completed",
                    "performed_by": null,
                    "performed_by_type": "system",
                    "reason": "Session completed. Actual duration: 9 mins. Settled ₹700",
                    "metadata": {
                        "actual_duration": 9,
                        "session_start_time": "2026-11-19 12:14:15",
                        "session_end_time": "2026-11-19 12:24:00",
                        "astrologer_earning": 700,
                        "commission_amount": 300,
                        "notes": null,
                        "reason": "slot_end"
                    },
                    "created_at": "2026-11-19T06:54:05.000000Z",
                    "updated_at": "2026-11-19T06:54:05.000000Z"
                },
                "... (6 items in total, same shape)"
            ]
        }
    ],
    "recordList": "<same items as data>"
}
```

**list: astrologer without astrologer_id** — `POST /api/getPractitionerAppointments` (Astrologer JWT, server time 2026-11-19 12:24:05) → **HTTP 200**

Request:
```json
{
    "filter": "all"
}
```
Response:
```json
{
    "status": 400,
    "message": "astrologer_id is required."
}
```


---

## 11. Notifications

No new notification types or events in this release. Changes: an ordinary disconnect (`leaveScheduledSession`) sends
**nothing**; `consultation_missed` is now sent at the slot end (previously 15 minutes later); completion notifications
are sent exactly once whether completion comes from an explicit End, a read after the slot end, or the command.

`session_connected` (type 38) — Customer:
```json
{
    "token": "<device_fcm_token>",
    "notification": {
        "title": "Consultation Session Connected",
        "body": "You are connected with Expert Name. Your session timer is running."
    },
    "data": {
        "title": "Consultation Session Connected",
        "description": "You are connected with Expert Name. Your session timer is running.",
        "click_action": "FLUTTER_NOTIFICATION_CLICK",
        "body": {
            "notificationType": 38,
            "event": "session_connected",
            "bookingId": 383,
            "booking_id": 383,
            "isReiki": 0,
            "serviceName": "Consultation",
            "astrologerId": 111,
            "astrologerName": "Expert Name",
            "customerName": "Customer Name",
            "bookingDate": "19 Nov, 12:14 PM",
            "slotStart": "2026-11-19 12:14:00",
            "duration": 10,
            "status": "in_progress",
            "legacyType": "session_timer_started",
            "session_start_time": "2026-11-19 12:14:15",
            "sessionEndAt": "2026-11-19 12:24:00",
            "description": "You are connected with Expert Name. Your session timer is running."
        }
    },
    "android": {
        "priority": "high",
        "notification": {
            "sound": "app_sound",
            "channel_id": "high_importance_notifications"
        }
    },
    "apns": {
        "payload": {
            "aps": {
                "sound": "app_sound.wav"
            }
        }
    }
}
```
(`data.body` is sent as a JSON **string**; shown decoded here for readability.)

`session_ended` (type 38) at the slot end — Customer (`endReason: "slot_end"`):
```json
{
    "token": "<device_fcm_token>",
    "notification": {
        "title": "Consultation Session Ended",
        "body": "Your Consultation session with Expert Name has ended."
    },
    "data": {
        "title": "Consultation Session Ended",
        "description": "Your Consultation session with Expert Name has ended.",
        "click_action": "FLUTTER_NOTIFICATION_CLICK",
        "body": {
            "notificationType": 38,
            "event": "session_ended",
            "bookingId": 383,
            "booking_id": 383,
            "isReiki": 0,
            "serviceName": "Consultation",
            "astrologerId": 111,
            "astrologerName": "Expert Name",
            "customerName": "Customer Name",
            "bookingDate": "19 Nov, 12:14 PM",
            "slotStart": "2026-11-19 12:14:00",
            "duration": 10,
            "status": "completed",
            "endReason": "slot_end",
            "description": "Your Consultation session with Expert Name has ended."
        }
    },
    "android": {
        "priority": "high",
        "notification": {
            "sound": "app_sound",
            "channel_id": "high_importance_notifications"
        }
    },
    "apns": {
        "payload": {
            "aps": {
                "sound": "app_sound.wav"
            }
        }
    }
}
```
(`data.body` is sent as a JSON **string**; shown decoded here for readability.)

`session_ended` after an explicit End — Customer (`endReason` = the `reason` sent):
```json
{
    "token": "<device_fcm_token>",
    "notification": {
        "title": "Reiki Session Ended",
        "body": "Your Reiki session with Other Expert has ended."
    },
    "data": {
        "title": "Reiki Session Ended",
        "description": "Your Reiki session with Other Expert has ended.",
        "click_action": "FLUTTER_NOTIFICATION_CLICK",
        "body": {
            "notificationType": 38,
            "event": "session_ended",
            "bookingId": 385,
            "booking_id": 385,
            "isReiki": 1,
            "serviceName": "Reiki",
            "astrologerId": 108,
            "astrologerName": "Other Expert",
            "customerName": "Other Customer",
            "bookingDate": "19 Nov, 12:14 PM",
            "slotStart": "2026-11-19 12:14:00",
            "duration": 10,
            "status": "completed",
            "endReason": "astrologer_ended",
            "description": "Your Reiki session with Other Expert has ended."
        }
    },
    "android": {
        "priority": "high",
        "notification": {
            "sound": "app_sound",
            "channel_id": "high_importance_notifications"
        }
    },
    "apns": {
        "payload": {
            "aps": {
                "sound": "app_sound.wav"
            }
        }
    }
}
```
(`data.body` is sent as a JSON **string**; shown decoded here for readability.)

`consultation_completed` (type 39) — Astrologer:
```json
{
    "token": "<device_fcm_token>",
    "notification": {
        "title": "Consultation Session Completed",
        "body": "Appointment #383 completed. ₹700 credited to your wallet."
    },
    "data": {
        "title": "Consultation Session Completed",
        "description": "Appointment #383 completed. ₹700 credited to your wallet.",
        "click_action": "FLUTTER_NOTIFICATION_CLICK",
        "body": {
            "notificationType": 39,
            "event": "consultation_completed",
            "bookingId": 383,
            "booking_id": 383,
            "isReiki": 0,
            "serviceName": "Consultation",
            "astrologerId": 111,
            "astrologerName": "Expert Name",
            "customerName": "Customer Name",
            "bookingDate": "19 Nov, 12:14 PM",
            "slotStart": "2026-11-19 12:14:00",
            "duration": 10,
            "status": "completed",
            "description": "Appointment #383 completed. ₹700 credited to your wallet."
        }
    },
    "android": {
        "priority": "high",
        "notification": {
            "sound": "app_sound",
            "channel_id": "high_importance_notifications"
        }
    },
    "apns": {
        "payload": {
            "aps": {
                "sound": "app_sound.wav"
            }
        }
    }
}
```
(`data.body` is sent as a JSON **string**; shown decoded here for readability.)

`consultation_missed` (type 39) — Customer:
```json
{
    "token": "<device_fcm_token>",
    "notification": {
        "title": "Consultation Session Missed",
        "body": "Your Consultation session with Other Expert scheduled for 19 Nov, 12:14 PM was missed."
    },
    "data": {
        "title": "Consultation Session Missed",
        "description": "Your Consultation session with Other Expert scheduled for 19 Nov, 12:14 PM was missed.",
        "click_action": "FLUTTER_NOTIFICATION_CLICK",
        "body": {
            "notificationType": 39,
            "event": "consultation_missed",
            "bookingId": 384,
            "booking_id": 384,
            "isReiki": 0,
            "serviceName": "Consultation",
            "astrologerId": 108,
            "astrologerName": "Other Expert",
            "customerName": "Other Customer",
            "bookingDate": "19 Nov, 12:14 PM",
            "slotStart": "2026-11-19 12:14:00",
            "duration": 10,
            "status": "missed",
            "description": "Your Consultation session with Other Expert scheduled for 19 Nov, 12:14 PM was missed."
        }
    },
    "android": {
        "priority": "high",
        "notification": {
            "sound": "app_sound",
            "channel_id": "high_importance_notifications"
        }
    },
    "apns": {
        "payload": {
            "aps": {
                "sound": "app_sound.wav"
            }
        }
    }
}
```
(`data.body` is sent as a JSON **string**; shown decoded here for readability.)


---

## 12. Source files

- `routes/api.php` (lines for the routes above)
- `app/Http/Controllers/API/User/ConsultationBookingController.php` — `initiateScheduledSession`, `joinScheduledSession`, `leaveScheduledSession`, `endScheduledSession`, `getAppointmentDetails`, `getSessionAvailability`, `getIncomingScheduledCalls`, `acceptScheduledCall`, `getCustomerAppointments`, `getPractitionerAppointments`, `settleIfSlotEnded`, `markMissedAtSlotEnd`, `completeSessionAtSlotEnd`, `finalizeConnectedSession`, `rejectJoinOutsideSlot`, `isLeaveRequest`
- `app/Models/ConsultationBooking.php` — `computeSessionState`, `booking_status` / `session_status` / `can_rejoin` accessors, `sessionTokenExpiresAt`, `checkAndMarkMissed`
- `app/Services/ConsultationNotifier.php`, `app/services/FCMService.php` (notification payloads)
- `app/Http/Middleware/ApiAuthenticate.php` (`api.auth`)
- `app/Console/Commands/ProcessConsultationSessions.php` (scheduled slot-end processing, when a scheduler runs it)
