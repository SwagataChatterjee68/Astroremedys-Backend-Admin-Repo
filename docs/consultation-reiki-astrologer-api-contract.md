# Consultation & Reiki — Astrologer App API Contract

Audience: Astrologer Flutter app developers. Generated on 2026-11-19 from the **current backend code**:
each request/response below was produced by calling the real endpoints inside a database transaction that was rolled
back (FCM and Agora REST faked, clock controlled). Nothing was sent or stored. Placeholders: `<agora_rtc_token>`,
`<agora_app_id>`, `<image_url>`, `<redacted>`, names ("Expert Name", "Customer Name", "Expert B", "Customer B").
Collapsed parts are marked: `<astrologer profile object>`, `<customer profile object>`, `"<same items as data>"`,
`"... (N items in total, same shape)"`, and list examples keep only the test bookings
(`"... (other items of this astrologer omitted from the documentation)"`). Everything else is verbatim.

Example timeline (Asia/Kolkata): slot **2026-11-19 13:37:00 → 2026-11-19 13:47:00** (10 minutes). Customer actions are shown only as context.

---

## 1. Rules for the Astrologer app

1. **Only the Customer starts a scheduled call.** The Astrologer never calls `initiateScheduledSession` (it returns 403 for an astrologer — §4.11). The Astrologer receives the call (`incoming_call` push / `getIncomingScheduledCalls`) and accepts or rejects it.
2. **`can_initiate_call` is a booking-level flag** ("the slot is open and a call may be started"). It is `true` for the Astrologer too during the slot (§3). In the Astrologer app use it only as "slot open / waiting for the customer's call", never to show a Call button.
3. **Rejoin only when `can_rejoin` is `true`.** Fetch fresh credentials with `getAppointmentDetails` (`data.agora`), join Agora, then call `joinScheduledSession` with `participant: "astrologer"`. **Never call `initiateScheduledSession` to rejoin.**
4. **After every successful Agora join** (first join and every rejoin) call `joinScheduledSession`.
5. **Ordinary disconnect** (network loss, app closed/backgrounded, Agora drop) **and the Leave button** → `leaveScheduledSession` (or `endScheduledSession` with `"mode":"leave"`). The session stays `in_progress` and rejoinable until the slot end. Nothing is completed or settled, no push is sent.
6. **End Session button** → `endScheduledSession` without `mode`. Permanent: completes the booking and settles the earning immediately; both parties get `session_ended` + `consultation_completed`.
7. The **same Leave/End behaviour applies to the Customer**; either party ending ends it for both.
8. **Calls only inside the exact slot:** start ≤ now < end. No 5-minute early start; nothing after the end (`early_join_minutes` = `late_grace_minutes` = 0).
9. **Ringing call:** the Astrologer has **60 s** (`ringing_timeout` in the push, `expires_in_seconds` in the API). Accept → `acceptScheduledCall` returns the Astrologer's Agora credentials; Reject → `rejectScheduledCall` (the Customer may call again within the slot, max 5 attempts). After 60 s the attempt is `unanswered` and accept returns 400. If the Customer hangs up first, the attempt becomes `failed`; **no push is sent to the Astrologer** (`call_cancelled` does not exist) — close the incoming UI on your own 60 s countdown or when `getIncomingScheduledCalls` no longer lists the call.
10. **Leave Agora** at `session_end_at` / `tokenExpiresAt` (slot end + 60 s, do not renew) and on `session_ended`.
11. **Slot end:** a session connected at least once becomes `completed` (settled once); never connected → `missed`. This happens when the booking is read or acted on (or by the scheduled command); the API never reports `in_progress` after the slot end.

---

## 2. State transitions (Astrologer view)

| From | Trigger | To (booking_status / session_status) | Push to Astrologer |
|---|---|---|---|
| — | Customer books | `pending` / `pending` | 33 `consultation_requested` |
| pending | `acceptConsultationBooking` | `upcoming` / `pending` | — (Customer gets 34 `consultation_accepted`) |
| pending | `rejectConsultationBooking` | `rejected` / `cancelled` (refund) | — (Customer gets 34 `consultation_rejected`) |
| upcoming | slot start | `ready` / `ready` | 35 `consultation_reminder` at T-10, `consultation_starting` at T-0 (scheduled command) |
| ready | Customer `initiateScheduledSession` | `ringing` / `ringing` | 36 `incoming_call` |
| ringing | `acceptScheduledCall` | `ringing` / `ringing` (until both join) | — (Customer gets 37 `call_accepted`) |
| ringing | `rejectScheduledCall` | `ready` / `ready` | — (Customer gets 37 `call_declined`) |
| ringing | 60 s, no answer | `ready` / `ready` | 37 `call_missed` (Customer gets `call_unanswered`) |
| ringing | Customer hangs up | `ready` / `ready` | **none** |
| ringing/ready | both `joinScheduledSession` | `in_progress` / `in_progress` | 38 `session_connected` |
| in_progress | `leaveScheduledSession` (either side) | `in_progress` (can_rejoin = true) | none |
| in_progress | `endScheduledSession` (either side) | `completed` / `completed` | 38 `session_ended` + 39 `consultation_completed` |
| in_progress | slot end | `completed` / `completed` | 38 `session_ended` (`endReason: "slot_end"`) + 39 `consultation_completed` |
| upcoming/ready/ringing | slot end, never connected | `missed` / `missed` | 39 `consultation_missed` |
| any open | Customer reschedules | `pending` / (acceptance reset) | 34 `consultation_rescheduled` |
| any open | Customer cancels | `cancelled` / `cancelled` | 34 `consultation_cancelled` |

### Captured states (`getAppointmentDetails`, Astrologer JWT)

| Scenario | booking_status | session_status | availability_state | can_initiate_call | can_rejoin | can_join | data.agora |
|---|---|---|---|---|---|---|---|
| 1 booking pending (astrologer) | `pending` | `pending` | `pending_acceptance` | false | false | false | null |
| 2 accepted, before slot | `upcoming` | `pending` | `too_early` | false | false | false | null |
| 11a one minute before slot start | `upcoming` | `pending` | `too_early` | false | false | false | null |
| 11b slot started, no call yet | `ready` | `ready` | `ready` | true | false | true | present |
| 4 ringing | `ringing` | `ringing` | `ringing` | false | false | true | present |
| 6 connected | `in_progress` | `in_progress` | `ongoing` | false | true | true | present |
| 7 astrologer disconnected | `in_progress` | `in_progress` | `ongoing` | false | true | true | present |
| 8 astrologer left (Leave) | `in_progress` | `in_progress` | `ongoing` | false | true | true | present |
| 9 after explicit End | `completed` | `completed` | `completed` | false | false | false | null |
| 12 slot ended after connection | `completed` | `completed` | `completed` | false | false | false | null |
| 13 slot ended without connection | `missed` | `missed` | `missed` | false | false | false | null |

---

## 3. Fields the Astrologer app needs (verified from captured responses)

| Field | Location | Type |
|---|---|---|
| can_initiate_call | booking object (`data` of getAppointmentDetails / end / leave; each list item) | boolean |
| can_rejoin | booking object | boolean |
| availability_state | booking object; also `data.availability_state` in getSessionAvailability / getScheduledCallDetails | string |
| booking_status | booking object (normalised UI status) | string |
| session_status | booking object; `data.session_status` in join / call details | string |
| active_attempt | `data.active_attempt` in getScheduledCallDetails only | object (or null) |
| session_end_at | `data.session_end_at` in acceptScheduledCall / initiateScheduledSession; `data.agora.session_end_at` in getAppointmentDetails | string |
| tokenExpiresAt | `data.agora.tokenExpiresAt` in acceptScheduledCall / getAppointmentDetails (Unix seconds) | integer |
| Agora app ID | `data.agora.appId` | string |
| channel name | `data.agora.channelName` (also `data.channel_name`) | string |
| UID | `data.agora.uid` = astrologer_id + 500000 | integer |
| token | `data.agora.token` | string |
| permitted call types | `data.permitted_call_types` in getSessionAvailability only | array |
| slot start / end | booking object `slot_start_datetime` / `slot_end_datetime`; getSessionAvailability `data.scheduled_start_time` / `data.scheduled_end_time` | string |

Value sets: `booking_status` ∈ pending, upcoming, ready, ringing, in_progress, completed, missed, rejected, cancelled ·
`session_status` ∈ pending, ready, ringing, in_progress, completed, missed, cancelled ·
`availability_state` ∈ pending_acceptance, too_early, ready, ringing, ongoing, completed, expired, missed, cancelled ·
call-attempt `status` ∈ ringing, accepted, connected, ended, rejected, unanswered, failed.
Agora: UID = `astrologer_id + 500000`; token expires at slot end + 60 s; a new channel per call attempt
(`consultation_{bookingId}_att{n}_{random}`). Before any call, `getAppointmentDetails` returns credentials for a
placeholder channel `consultation_session_{bookingId}` — **do not join it**; join only the channel from `acceptScheduledCall`
(or, when rejoining, from `getAppointmentDetails` while `can_rejoin` is `true`).

---

## 4. Endpoints

| Endpoint | Route | Auth |
|---|---|---|
| Booking requests / lists | `POST /api/getPractitionerAppointments` | none on the route; send the JWT. **`astrologer_id` is required** (§4.13). Ownership log-only today. |
| Booking details | `POST /api/getAppointmentDetails` | none on the route; send the JWT. Agora credentials only for the booking's own astrologer. |
| Accept / reject booking | `POST /api/acceptConsultationBooking`, `POST /api/rejectConsultationBooking` (also `respondAppointment` with `action`) | `api.auth` + owner check (401/403) |
| Session availability | `GET|POST /api/getSessionAvailability` | 403 for another authenticated user |
| Incoming calls | `GET|POST /api/getIncomingScheduledCalls` | `api.auth` (401) |
| Call details | `GET|POST /api/getScheduledCallDetails` | `api.auth` |
| Accept / reject call | `POST /api/acceptScheduledCall`, `POST /api/rejectScheduledCall` | `api.auth` + owner check |
| Join | `POST /api/joinScheduledSession` (aliases `joinAppointmentSession`, `joinConsultationSession`, `joinVideoSession`, `joinCallSession`) | JWT checked in code (401/403) |
| Leave | `POST /api/leaveScheduledSession` | JWT checked in code (401/403) |
| End | `POST /api/endScheduledSession` (aliases `completeAppointmentSession`, `completeConsultationSession`) | JWT checked in code (401/403) |

Base URL `https://astroremedys.com/api/`, headers `Content-Type: application/json`, `Accept: application/json`,
`Authorization: Bearer <astrologer JWT>`. `booking_id` also accepts `bookingId` / `id`. Always check the body `status`
as well as the HTTP code (some validation errors return HTTP 200 with `"status": 400`).

Request parameters:
- `getPractitionerAppointments`: **required** `astrologer_id`; optional `filter` (`all` default | `pending` | `upcoming` | `completed` | `cancelled` | `missed`; rejected bookings are in `cancelled`), `is_reiki` (0/1), `page`, `limit` (default 15).
- `acceptConsultationBooking`: **required** `booking_id`. `rejectConsultationBooking`: **required** `booking_id`, `reason` (alias `rejection_reason`).
- `getAppointmentDetails`, `getSessionAvailability`, `getScheduledCallDetails`: **required** `booking_id`.
- `getIncomingScheduledCalls`: optional `booking_id`, `attempt_id` (none = all ringing calls of this astrologer).
- `acceptScheduledCall`: **required** `booking_id`, `attempt_id`. `rejectScheduledCall`: **required** `booking_id`; optional `attempt_id` (latest attempt if omitted), `reason`.
- `joinScheduledSession`: **required** `booking_id`, `participant` = `astrologer`.
- `leaveScheduledSession`: **required** `booking_id`; optional `reason`.
- `endScheduledSession`: **required** `booking_id`; optional `reason`, `notes`, `mode` (`leave`|`disconnect`|`disconnected` → leave), `final` (`false` → leave).

### 4.1 Booking is pending
**list: pending requests** — `POST /api/getPractitionerAppointments` (Astrologer JWT, server time 2026-11-19 13:25:00) → **HTTP 200**

Request:
```json
{
    "astrologer_id": 111,
    "filter": "pending",
    "limit": 50
}
```
Response:
```json
{
    "status": 200,
    "message": "Practitioner appointments retrieved successfully.",
    "total": 2,
    "page": 1,
    "limit": 50,
    "data": [
        {
            "id": 396,
            "user_id": 196,
            "astrologer_id": 111,
            "consultation_service_id": 13,
            "is_reiki": 0,
            "booking_date": "2026-11-19",
            "booking_time": "13:37:00",
            "duration": 10,
            "end_time": "13:47:00",
            "amount": "1000.00",
            "gst": "180.00",
            "coupon_discount": "0.00",
            "total_amount": "1180.00",
            "coupon_code": null,
            "payment_method": "wallet",
            "payment_id": null,
            "payment_status": "paid",
            "status": "confirmed",
            "practitioner_acceptance": "pending",
            "accepted_at": null,
            "rejection_reason": null,
            "session_status": "pending",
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
            "created_at": "2026-11-19T07:55:00.000000Z",
            "updated_at": "2026-11-19T07:55:00.000000Z",
            "astrologerName": "Expert Name",
            "astrologer_name": "Expert Name",
            "astrologerProfileImage": "<image_url>",
            "astrologer_profile_image": "<image_url>",
            "profileImage": "<image_url>",
            "profile_image": "<image_url>",
            "astrologerId": 111,
            "booking_status": "pending",
            "service_name": "Palmistry",
            "images": [
                "<image_url>"
            ],
            "is_session_active": false,
            "is_slot_active": false,
            "availability_state": "pending_acceptance",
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
            "slot_status": "pending_acceptance",
            "slot_start_datetime": "2026-11-19 13:37:00",
            "slot_end_datetime": "2026-11-19 13:47:00",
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
            "session_message": "Waiting for practitioner acceptance.",
            "user": "<customer profile object>",
            "astrologer": "<astrologer profile object>",
            "histories": []
        },
        "... (other items of this astrologer omitted from the documentation)"
    ],
    "recordList": "<same items as data>"
}
```

**details: 1 booking pending (astrologer)** — `POST /api/getAppointmentDetails` (Astrologer JWT, server time 2026-11-19 13:25:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 396,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "confirmed",
        "practitioner_acceptance": "pending",
        "accepted_at": null,
        "rejection_reason": null,
        "session_status": "pending",
        "session_start_time": null,
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": null,
        "channel_name": "consultation_session_396",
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
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T07:55:00.000000Z",
        "agora": null,
        "astrologerName": "Expert Name",
        "astrologer_name": "Expert Name",
        "astrologerProfileImage": "<image_url>",
        "astrologer_profile_image": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "booking_status": "pending",
        "service_name": "Palmistry",
        "images": [
            "<image_url>"
        ],
        "is_session_active": false,
        "is_slot_active": false,
        "availability_state": "pending_acceptance",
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
        "slot_status": "pending_acceptance",
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "session_message": "Waiting for practitioner acceptance.",
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object>",
        "histories": [],
        "call_attempts": []
    }
}
```


### 4.2 Astrologer accepts / rejects the booking
**accept booking** — `POST /api/acceptConsultationBooking` (Astrologer JWT, server time 2026-11-19 13:25:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Consultation booking accepted successfully.",
    "data": {
        "id": 396,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "accepted_at": "2026-11-19 13:25:00",
        "rejection_reason": null,
        "session_status": "pending",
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
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T07:55:00.000000Z",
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "session_message": "Scheduled session has not started yet. It starts at 01:37 PM on 19 Nov, 2026.",
        "astrologer_name": "Expert Name",
        "astrologerName": "Expert Name",
        "astrologer_profile_image": "<image_url>",
        "astrologerProfileImage": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object>"
    }
}
```

**accept booking: repeat** — `POST /api/acceptConsultationBooking` (Astrologer JWT, server time 2026-11-19 13:25:00) → **HTTP 400**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 400,
    "message": "Cannot accept: This Consultation appointment has already been accepted."
}
```

**reject booking** — `POST /api/rejectConsultationBooking` (Astrologer JWT, server time 2026-11-19 13:25:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 397,
    "reason": "Not available at this time"
}
```
Response:
```json
{
    "status": 200,
    "message": "Reiki booking rejected successfully. ₹1180 refunded to user wallet.",
    "data": {
        "id": 397,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 1,
        "is_reiki": 1,
        "booking_date": "2026-11-19",
        "booking_time": "16:37:00",
        "duration": 10,
        "end_time": "16:47:00",
        "amount": "1000.00",
        "gst": "180.00",
        "coupon_discount": "0.00",
        "total_amount": "1180.00",
        "coupon_code": null,
        "payment_method": "wallet",
        "payment_id": null,
        "payment_status": "paid",
        "status": "cancelled",
        "practitioner_acceptance": "rejected",
        "accepted_at": null,
        "rejection_reason": "Not available at this time",
        "session_status": "cancelled",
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
        "cancelled_by": "astrologer",
        "cancellation_reason": null,
        "cancelled_at": "2026-11-19 13:25:00",
        "refund_amount": "1180.00",
        "refund_status": "refunded",
        "refund_method": "wallet",
        "refund_txn_id": "REF-3FD7AJ7DUT",
        "commission_percentage": null,
        "commission_amount": null,
        "astrologer_earning": null,
        "settlement_status": "pending",
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T07:55:00.000000Z",
        "booking_status": "rejected",
        "service_name": "Child Birth Healing",
        "images": [
            "<image_url>"
        ],
        "is_session_active": false,
        "is_slot_active": false,
        "availability_state": "cancelled",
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
        "slot_status": "cancelled",
        "slot_start_datetime": "2026-11-19 16:37:00",
        "slot_end_datetime": "2026-11-19 16:47:00",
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
        "session_message": "Appointment is cancelled.",
        "astrologer_name": "Expert Name",
        "astrologerName": "Expert Name",
        "astrologer_profile_image": "<image_url>",
        "astrologerProfileImage": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 111,
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object>"
    }
}
```

**reject booking: missing reason** — `POST /api/rejectConsultationBooking` (Astrologer JWT, server time 2026-11-19 13:25:00) → **HTTP 400**

Request:
```json
{
    "booking_id": 397
}
```
Response:
```json
{
    "status": 400,
    "message": "Rejection reason is required."
}
```


### 4.3 Before the slot starts
**details: 11a one minute before slot start** — `POST /api/getAppointmentDetails` (Astrologer JWT, server time 2026-11-19 13:36:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 396,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "accepted_at": "2026-11-19 13:25:00",
        "rejection_reason": null,
        "session_status": "pending",
        "session_start_time": null,
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": null,
        "channel_name": "consultation_session_396",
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
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T07:55:00.000000Z",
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "session_message": "Scheduled session has not started yet. It starts at 01:37 PM on 19 Nov, 2026.",
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object>",
        "histories": [
            {
                "id": 484,
                "booking_id": 396,
                "action": "accepted",
                "old_status": "confirmed",
                "new_status": "confirmed",
                "performed_by": 111,
                "performed_by_type": "astrologer",
                "reason": "Expert Name accepted the Consultation appointment.",
                "metadata": {
                    "accepted_at": "2026-11-19 13:25:00",
                    "is_reiki": 0
                },
                "created_at": "2026-11-19T07:55:00.000000Z",
                "updated_at": "2026-11-19T07:55:00.000000Z"
            }
        ],
        "call_attempts": []
    }
}
```

**join before slot start** — `POST /api/joinScheduledSession` (Astrologer JWT, server time 2026-11-19 13:36:00) → **HTTP 400**

Request:
```json
{
    "booking_id": 396,
    "participant": "astrologer"
}
```
Response:
```json
{
    "status": 400,
    "message": "Scheduled session has not started yet.",
    "session_message": "Scheduled session has not started yet. It starts at 01:37 PM on 19 Nov, 2026.",
    "availability_state": "too_early",
    "booking_status": "upcoming",
    "can_rejoin": false,
    "slot_start_datetime": "2026-11-19 13:37:00",
    "slot_end_datetime": "2026-11-19 13:47:00"
}
```


### 4.4 Scheduled slot starts
**details: 11b slot started, no call yet** — `POST /api/getAppointmentDetails` (Astrologer JWT, server time 2026-11-19 13:37:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 396,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "accepted_at": "2026-11-19 13:25:00",
        "rejection_reason": null,
        "session_status": "ready",
        "session_start_time": null,
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": null,
        "channel_name": "consultation_session_396",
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
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T08:07:00.000000Z",
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_session_396",
            "token": "<agora_rtc_token>",
            "uid": 500111,
            "tokenExpiresAt": 1795076280,
            "session_end_at": "2026-11-19 13:47:00"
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer": "<astrologer profile object>",
        "histories": [
            {
                "id": 484,
                "booking_id": 396,
                "action": "accepted",
                "old_status": "confirmed",
                "new_status": "confirmed",
                "performed_by": 111,
                "performed_by_type": "astrologer",
                "reason": "Expert Name accepted the Consultation appointment.",
                "metadata": {
                    "accepted_at": "2026-11-19 13:25:00",
                    "is_reiki": 0
                },
                "created_at": "2026-11-19T07:55:00.000000Z",
                "updated_at": "2026-11-19T07:55:00.000000Z"
            }
        ],
        "call_attempts": []
    }
}
```

**availability at slot start** — `POST /api/getSessionAvailability` (Astrologer JWT, server time 2026-11-19 13:37:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Session availability retrieved successfully.",
    "data": {
        "booking_id": 396,
        "service_name": "Palmistry",
        "is_reiki": 0,
        "booking_status": "confirmed",
        "practitioner_acceptance": "accepted",
        "session_status": "ready",
        "scheduled_start_time": "2026-11-19 13:37:00",
        "scheduled_end_time": "2026-11-19 13:47:00",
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


### 4.5 Customer initiates the call (context)
**customer initiates (context)** — `POST /api/initiateScheduledSession` (Customer JWT (context), server time 2026-11-19 13:37:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396,
    "call_type": "video"
}
```
Response:
```json
{
    "status": 200,
    "message": "Call initiated. Waiting for practitioner to connect.",
    "data": {
        "booking_id": 396,
        "channel_name": "consultation_396_att1_116c7273",
        "call_type": "video",
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_396_att1_116c7273",
            "token": "<agora_rtc_token>",
            "uid": 196,
            "tokenExpiresAt": 1795076280
        },
        "session_end_at": "2026-11-19 13:47:00",
        "session_status": "ringing",
        "ringing_timeout_seconds": 60,
        "attempt_id": 124,
        "attempt": 1
    }
}
```


### 4.6 Astrologer receives the incoming call
**incoming calls (list)** — `POST /api/getIncomingScheduledCalls` (Astrologer JWT, server time 2026-11-19 13:37:00) → **HTTP 200**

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
        "attempt_id": 124,
        "booking_id": 396,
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
        "channel_name": "consultation_396_att1_116c7273",
        "customer": {
            "id": 196,
            "name": "Customer Name",
            "profile": "<image_url>"
        }
    },
    "calls": [
        {
            "attempt_id": 124,
            "booking_id": 396,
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
            "channel_name": "consultation_396_att1_116c7273",
            "customer": {
                "id": 196,
                "name": "Customer Name",
                "profile": "<image_url>"
            }
        }
    ]
}
```

**incoming calls (one booking)** — `POST /api/getIncomingScheduledCalls` (Astrologer JWT, server time 2026-11-19 13:37:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Incoming scheduled call retrieved successfully.",
    "data": {
        "attempt_id": 124,
        "booking_id": 396,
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
        "channel_name": "consultation_396_att1_116c7273",
        "customer": {
            "id": 196,
            "name": "Customer Name",
            "profile": "<image_url>"
        }
    }
}
```

**call details while ringing** — `POST /api/getScheduledCallDetails` (Astrologer JWT, server time 2026-11-19 13:37:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Call details retrieved.",
    "data": {
        "booking_id": 396,
        "session_status": "ringing",
        "channel_name": "consultation_396_att1_116c7273",
        "call_initiated_at": "2026-11-19 13:37:00",
        "call_accepted_at": null,
        "customer_joined_at": null,
        "astrologer_joined_at": null,
        "session_start_time": null,
        "is_connected": false,
        "availability_state": "ringing",
        "call_attempts": [
            {
                "id": 124,
                "booking_id": 396,
                "attempt_number": 1,
                "channel_name": "consultation_396_att1_116c7273",
                "call_type": "video",
                "status": "ringing",
                "initiated_at": "2026-11-19T08:07:00.000000Z",
                "accepted_at": null,
                "customer_joined_at": null,
                "astrologer_joined_at": null,
                "connected_at": null,
                "ended_at": null,
                "duration_seconds": 0,
                "end_reason": null,
                "agora_events": null,
                "created_at": "2026-11-19T08:07:00.000000Z",
                "updated_at": "2026-11-19T08:07:00.000000Z"
            }
        ],
        "active_attempt": {
            "attempt_id": 124,
            "attempt_number": 1,
            "status": "ringing",
            "channel_name": "consultation_396_att1_116c7273",
            "call_type": "video",
            "call_type_numeric": 11,
            "callType": "video",
            "is_video": true,
            "is_audio": false,
            "initiated_at": "2026-11-19 13:37:00",
            "accepted_at": null,
            "customer_joined_at": null,
            "astrologer_joined_at": null,
            "connected_at": null,
            "agora": {
                "appId": "<agora_app_id>",
                "channelName": "consultation_396_att1_116c7273",
                "token": "<agora_rtc_token>",
                "uid": 500111,
                "role": "astrologer"
            }
        },
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_396_att1_116c7273",
            "token": "<agora_rtc_token>",
            "uid": 500111,
            "role": "astrologer"
        }
    }
}
```


### 4.7 Astrologer accepts the incoming call
Agora credentials: **`data.agora`** (`appId`, `channelName`, `token`, `uid`, `tokenExpiresAt`) and **`data.session_end_at`**.
**accept incoming call** — `POST /api/acceptScheduledCall` (Astrologer JWT, server time 2026-11-19 13:37:20) → **HTTP 200**

Request:
```json
{
    "booking_id": 396,
    "attempt_id": 124
}
```
Response:
```json
{
    "status": 200,
    "message": "Call attempt accepted successfully.",
    "data": {
        "attempt_id": 124,
        "booking_id": 396,
        "status": "accepted",
        "channel_name": "consultation_396_att1_116c7273",
        "call_type": "video",
        "call_type_numeric": 11,
        "callType": "video",
        "is_video": true,
        "is_audio": false,
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_396_att1_116c7273",
            "token": "<agora_rtc_token>",
            "uid": 500111,
            "tokenExpiresAt": 1795076280
        },
        "session_end_at": "2026-11-19 13:47:00"
    }
}
```

**accept incoming call: repeat** — `POST /api/acceptScheduledCall` (Astrologer JWT, server time 2026-11-19 13:37:20) → **HTTP 400**

Request:
```json
{
    "booking_id": 396,
    "attempt_id": 124
}
```
Response:
```json
{
    "status": 400,
    "message": "Cannot accept: Call attempt has already been accepted.",
    "attempt_status": "accepted"
}
```


### 4.8 Agora connection succeeds → joinScheduledSession
**join after Agora join (astrologer first)** — `POST /api/joinScheduledSession` (Astrologer JWT, server time 2026-11-19 13:37:20) → **HTTP 200**

Request:
```json
{
    "booking_id": 396,
    "participant": "astrologer"
}
```
Response:
```json
{
    "status": 200,
    "message": "Waiting for peer to join media channel.",
    "data": {
        "booking_id": 396,
        "participant": "astrologer",
        "is_connected": false,
        "session_status": "ringing",
        "session_start_time": null,
        "customer_joined": false,
        "astrologer_joined": true
    }
}
```

**customer joins (context)** — `POST /api/joinScheduledSession` (Customer JWT (context), server time 2026-11-19 13:37:20) → **HTTP 200**

Request:
```json
{
    "booking_id": 396,
    "participant": "customer"
}
```
Response:
```json
{
    "status": 200,
    "message": "Session is fully connected and ongoing.",
    "data": {
        "booking_id": 396,
        "participant": "customer",
        "is_connected": true,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 13:37:20",
        "customer_joined": true,
        "astrologer_joined": true
    }
}
```

**details: 6 connected** — `POST /api/getAppointmentDetails` (Astrologer JWT, server time 2026-11-19 13:37:20) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 396,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "accepted_at": "2026-11-19 13:25:00",
        "rejection_reason": null,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 13:37:20",
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": "agora_video",
        "channel_name": "consultation_396_att1_116c7273",
        "call_initiated_at": "2026-11-19 13:37:00",
        "call_accepted_at": "2026-11-19 13:37:20",
        "customer_joined_at": "2026-11-19 13:37:20",
        "astrologer_joined_at": "2026-11-19 13:37:20",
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
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T08:07:20.000000Z",
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_396_att1_116c7273",
            "token": "<agora_rtc_token>",
            "uid": 500111,
            "tokenExpiresAt": 1795076280,
            "session_end_at": "2026-11-19 13:47:00"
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer": "<astrologer profile object>",
        "histories": [
            {
                "id": 490,
                "booking_id": 396,
                "action": "session_connected",
                "old_status": "confirmed",
                "new_status": "confirmed",
                "performed_by": null,
                "performed_by_type": "system",
                "reason": "Both customer and practitioner connected to Agora channel. Official session timer started.",
                "metadata": {
                    "channel_name": "consultation_396_att1_116c7273",
                    "customer_joined_at": "2026-11-19T08:07:20.000000Z",
                    "astrologer_joined_at": "2026-11-19 13:37:20",
                    "session_start_time": "2026-11-19 13:37:20"
                },
                "created_at": "2026-11-19T08:07:20.000000Z",
                "updated_at": "2026-11-19T08:07:20.000000Z"
            },
            "... (4 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 124,
                "booking_id": 396,
                "attempt_number": 1,
                "channel_name": "consultation_396_att1_116c7273",
                "call_type": "video",
                "status": "connected",
                "initiated_at": "2026-11-19T08:07:00.000000Z",
                "accepted_at": "2026-11-19T08:07:20.000000Z",
                "customer_joined_at": "2026-11-19T08:07:20.000000Z",
                "astrologer_joined_at": null,
                "connected_at": "2026-11-19T08:07:20.000000Z",
                "ended_at": null,
                "duration_seconds": 0,
                "end_reason": null,
                "agora_events": null,
                "created_at": "2026-11-19T08:07:00.000000Z",
                "updated_at": "2026-11-19T08:07:20.000000Z"
            }
        ]
    }
}
```

**call details while connected** — `POST /api/getScheduledCallDetails` (Astrologer JWT, server time 2026-11-19 13:37:20) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Call details retrieved.",
    "data": {
        "booking_id": 396,
        "session_status": "in_progress",
        "channel_name": "consultation_396_att1_116c7273",
        "call_initiated_at": "2026-11-19 13:37:00",
        "call_accepted_at": "2026-11-19 13:37:20",
        "customer_joined_at": "2026-11-19 13:37:20",
        "astrologer_joined_at": "2026-11-19 13:37:20",
        "session_start_time": "2026-11-19 13:37:20",
        "is_connected": true,
        "availability_state": "ongoing",
        "call_attempts": [
            {
                "id": 124,
                "booking_id": 396,
                "attempt_number": 1,
                "channel_name": "consultation_396_att1_116c7273",
                "call_type": "video",
                "status": "connected",
                "initiated_at": "2026-11-19T08:07:00.000000Z",
                "accepted_at": "2026-11-19T08:07:20.000000Z",
                "customer_joined_at": "2026-11-19T08:07:20.000000Z",
                "astrologer_joined_at": null,
                "connected_at": "2026-11-19T08:07:20.000000Z",
                "ended_at": null,
                "duration_seconds": 0,
                "end_reason": null,
                "agora_events": null,
                "created_at": "2026-11-19T08:07:00.000000Z",
                "updated_at": "2026-11-19T08:07:20.000000Z"
            }
        ],
        "active_attempt": {
            "attempt_id": 124,
            "attempt_number": 1,
            "status": "connected",
            "channel_name": "consultation_396_att1_116c7273",
            "call_type": "video",
            "call_type_numeric": 11,
            "callType": "video",
            "is_video": true,
            "is_audio": false,
            "initiated_at": "2026-11-19 13:37:00",
            "accepted_at": "2026-11-19 13:37:20",
            "customer_joined_at": "2026-11-19 13:37:20",
            "astrologer_joined_at": null,
            "connected_at": "2026-11-19 13:37:20",
            "agora": {
                "appId": "<agora_app_id>",
                "channelName": "consultation_396_att1_116c7273",
                "token": "<agora_rtc_token>",
                "uid": 500111,
                "role": "astrologer"
            }
        },
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_396_att1_116c7273",
            "token": "<agora_rtc_token>",
            "uid": 500111,
            "role": "astrologer"
        }
    }
}
```


### 4.9 Astrologer accidentally disconnects
**accidental disconnect (leaveScheduledSession)** — `POST /api/leaveScheduledSession` (Astrologer JWT, server time 2026-11-19 13:39:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396,
    "reason": "network_lost"
}
```
Response:
```json
{
    "status": 200,
    "message": "You left the session. It stays active until the scheduled end time and can be rejoined.",
    "data": {
        "id": 396,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "accepted_at": "2026-11-19 13:25:00",
        "rejection_reason": null,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 13:37:20",
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": "agora_video",
        "channel_name": "consultation_396_att1_116c7273",
        "call_initiated_at": "2026-11-19 13:37:00",
        "call_accepted_at": "2026-11-19 13:37:20",
        "customer_joined_at": "2026-11-19 13:37:20",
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
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T08:09:00.000000Z",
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer": "<astrologer profile object>"
    }
}
```

**details: 7 astrologer disconnected** — `POST /api/getAppointmentDetails` (Astrologer JWT, server time 2026-11-19 13:39:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 396,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "accepted_at": "2026-11-19 13:25:00",
        "rejection_reason": null,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 13:37:20",
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": "agora_video",
        "channel_name": "consultation_396_att1_116c7273",
        "call_initiated_at": "2026-11-19 13:37:00",
        "call_accepted_at": "2026-11-19 13:37:20",
        "customer_joined_at": "2026-11-19 13:37:20",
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
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T08:09:00.000000Z",
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_396_att1_116c7273",
            "token": "<agora_rtc_token>",
            "uid": 500111,
            "tokenExpiresAt": 1795076280,
            "session_end_at": "2026-11-19 13:47:00"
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer": "<astrologer profile object>",
        "histories": [
            {
                "id": 491,
                "booking_id": 396,
                "action": "participant_left",
                "old_status": "confirmed",
                "new_status": "confirmed",
                "performed_by": 111,
                "performed_by_type": "astrologer",
                "reason": "Astrologer left the session (network_lost). The session stays active until the slot end and can be rejoined.",
                "metadata": {
                    "reason": "network_lost",
                    "slot_end": "2026-11-19 13:47:00"
                },
                "created_at": "2026-11-19T08:09:00.000000Z",
                "updated_at": "2026-11-19T08:09:00.000000Z"
            },
            "... (5 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 124,
                "booking_id": 396,
                "attempt_number": 1,
                "channel_name": "consultation_396_att1_116c7273",
                "call_type": "video",
                "status": "connected",
                "initiated_at": "2026-11-19T08:07:00.000000Z",
                "accepted_at": "2026-11-19T08:07:20.000000Z",
                "customer_joined_at": "2026-11-19T08:07:20.000000Z",
                "astrologer_joined_at": null,
                "connected_at": "2026-11-19T08:07:20.000000Z",
                "ended_at": null,
                "duration_seconds": 0,
                "end_reason": null,
                "agora_events": null,
                "created_at": "2026-11-19T08:07:00.000000Z",
                "updated_at": "2026-11-19T08:07:20.000000Z"
            }
        ]
    }
}
```

**initiate to rejoin (wrong)** — `POST /api/initiateScheduledSession` (Customer JWT (context), server time 2026-11-19 13:39:00) → **HTTP 400**

Request:
```json
{
    "booking_id": 396,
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


### 4.10 Astrologer rejoins an active session
**rejoin: fresh credentials** — `POST /api/getAppointmentDetails` (Astrologer JWT, server time 2026-11-19 13:40:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 396,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "accepted_at": "2026-11-19 13:25:00",
        "rejection_reason": null,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 13:37:20",
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": "agora_video",
        "channel_name": "consultation_396_att1_116c7273",
        "call_initiated_at": "2026-11-19 13:37:00",
        "call_accepted_at": "2026-11-19 13:37:20",
        "customer_joined_at": "2026-11-19 13:37:20",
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
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T08:09:00.000000Z",
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_396_att1_116c7273",
            "token": "<agora_rtc_token>",
            "uid": 500111,
            "tokenExpiresAt": 1795076280,
            "session_end_at": "2026-11-19 13:47:00"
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer": "<astrologer profile object>",
        "histories": [
            {
                "id": 491,
                "booking_id": 396,
                "action": "participant_left",
                "old_status": "confirmed",
                "new_status": "confirmed",
                "performed_by": 111,
                "performed_by_type": "astrologer",
                "reason": "Astrologer left the session (network_lost). The session stays active until the slot end and can be rejoined.",
                "metadata": {
                    "reason": "network_lost",
                    "slot_end": "2026-11-19 13:47:00"
                },
                "created_at": "2026-11-19T08:09:00.000000Z",
                "updated_at": "2026-11-19T08:09:00.000000Z"
            },
            "... (5 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 124,
                "booking_id": 396,
                "attempt_number": 1,
                "channel_name": "consultation_396_att1_116c7273",
                "call_type": "video",
                "status": "connected",
                "initiated_at": "2026-11-19T08:07:00.000000Z",
                "accepted_at": "2026-11-19T08:07:20.000000Z",
                "customer_joined_at": "2026-11-19T08:07:20.000000Z",
                "astrologer_joined_at": null,
                "connected_at": "2026-11-19T08:07:20.000000Z",
                "ended_at": null,
                "duration_seconds": 0,
                "end_reason": null,
                "agora_events": null,
                "created_at": "2026-11-19T08:07:00.000000Z",
                "updated_at": "2026-11-19T08:07:20.000000Z"
            }
        ]
    }
}
```

**rejoin: joinScheduledSession** — `POST /api/joinScheduledSession` (Astrologer JWT, server time 2026-11-19 13:40:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396,
    "participant": "astrologer"
}
```
Response:
```json
{
    "status": 200,
    "message": "Session is fully connected and ongoing.",
    "data": {
        "booking_id": 396,
        "participant": "astrologer",
        "is_connected": true,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 13:37:20",
        "customer_joined": true,
        "astrologer_joined": true
    }
}
```


### 4.11 Astrologer explicitly chooses Leave
Same API as an accidental disconnect (`leaveScheduledSession`, or `endScheduledSession` with `mode: "leave"`):
**explicit Leave (endScheduledSession mode=leave)** — `POST /api/endScheduledSession` (Astrologer JWT, server time 2026-11-19 13:41:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396,
    "mode": "leave",
    "reason": "astrologer_left"
}
```
Response:
```json
{
    "status": 200,
    "message": "You left the session. It stays active until the scheduled end time and can be rejoined.",
    "data": {
        "id": 396,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "accepted_at": "2026-11-19 13:25:00",
        "rejection_reason": null,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 13:37:20",
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": "agora_video",
        "channel_name": "consultation_396_att1_116c7273",
        "call_initiated_at": "2026-11-19 13:37:00",
        "call_accepted_at": "2026-11-19 13:37:20",
        "customer_joined_at": "2026-11-19 13:37:20",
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
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T08:11:00.000000Z",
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer": "<astrologer profile object>"
    }
}
```

**details: 8 astrologer left (Leave)** — `POST /api/getAppointmentDetails` (Astrologer JWT, server time 2026-11-19 13:41:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 396,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "accepted_at": "2026-11-19 13:25:00",
        "rejection_reason": null,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 13:37:20",
        "session_end_time": null,
        "actual_duration": null,
        "session_channel": "agora_video",
        "channel_name": "consultation_396_att1_116c7273",
        "call_initiated_at": "2026-11-19 13:37:00",
        "call_accepted_at": "2026-11-19 13:37:20",
        "customer_joined_at": "2026-11-19 13:37:20",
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
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T08:11:00.000000Z",
        "agora": {
            "appId": "<agora_app_id>",
            "channelName": "consultation_396_att1_116c7273",
            "token": "<agora_rtc_token>",
            "uid": 500111,
            "tokenExpiresAt": 1795076280,
            "session_end_at": "2026-11-19 13:47:00"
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer": "<astrologer profile object>",
        "histories": [
            {
                "id": 492,
                "booking_id": 396,
                "action": "participant_left",
                "old_status": "confirmed",
                "new_status": "confirmed",
                "performed_by": 111,
                "performed_by_type": "astrologer",
                "reason": "Astrologer left the session (astrologer_left). The session stays active until the slot end and can be rejoined.",
                "metadata": {
                    "reason": "astrologer_left",
                    "slot_end": "2026-11-19 13:47:00"
                },
                "created_at": "2026-11-19T08:11:00.000000Z",
                "updated_at": "2026-11-19T08:11:00.000000Z"
            },
            "... (6 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 124,
                "booking_id": 396,
                "attempt_number": 1,
                "channel_name": "consultation_396_att1_116c7273",
                "call_type": "video",
                "status": "connected",
                "initiated_at": "2026-11-19T08:07:00.000000Z",
                "accepted_at": "2026-11-19T08:07:20.000000Z",
                "customer_joined_at": "2026-11-19T08:07:20.000000Z",
                "astrologer_joined_at": null,
                "connected_at": "2026-11-19T08:07:20.000000Z",
                "ended_at": null,
                "duration_seconds": 0,
                "end_reason": null,
                "agora_events": null,
                "created_at": "2026-11-19T08:07:00.000000Z",
                "updated_at": "2026-11-19T08:07:20.000000Z"
            }
        ]
    }
}
```

**rejoin after Leave** — `POST /api/joinScheduledSession` (Astrologer JWT, server time 2026-11-19 13:42:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 396,
    "participant": "astrologer"
}
```
Response:
```json
{
    "status": 200,
    "message": "Session is fully connected and ongoing.",
    "data": {
        "booking_id": 396,
        "participant": "astrologer",
        "is_connected": true,
        "session_status": "in_progress",
        "session_start_time": "2026-11-19 13:37:20",
        "customer_joined": true,
        "astrologer_joined": true
    }
}
```

An astrologer cannot start the call:
**initiate by astrologer** — `POST /api/initiateScheduledSession` (Astrologer JWT, server time 2026-11-19 13:36:00) → **HTTP 403**

Request:
```json
{
    "booking_id": 396,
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


### 4.12 Astrologer explicitly chooses End Session
**explicit End Session** — `POST /api/endScheduledSession` (Astrologer JWT (second test astrologer), server time 2026-11-19 13:42:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 399,
    "reason": "astrologer_ended"
}
```
Response:
```json
{
    "status": 200,
    "message": "Appointment session completed and settled successfully.",
    "data": {
        "id": 399,
        "user_id": 201,
        "astrologer_id": 108,
        "consultation_service_id": 1,
        "is_reiki": 1,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "session_start_time": "2026-11-19 13:38:00",
        "session_end_time": "2026-11-19 13:42:00",
        "actual_duration": 4,
        "session_channel": "agora_call",
        "channel_name": "consultation_399_att1_8d585aa5",
        "call_initiated_at": "2026-11-19 13:38:00",
        "call_accepted_at": "2026-11-19 13:38:00",
        "customer_joined_at": "2026-11-19 13:38:00",
        "astrologer_joined_at": "2026-11-19 13:38:00",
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
        "created_at": "2026-11-19T08:08:00.000000Z",
        "updated_at": "2026-11-19T08:12:00.000000Z",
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer_name": "Expert B",
        "astrologerName": "Expert B",
        "astrologer_profile_image": "<image_url>",
        "astrologerProfileImage": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 108,
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object>"
    }
}
```

**details: 9 after explicit End** — `POST /api/getAppointmentDetails` (Astrologer JWT (second test astrologer), server time 2026-11-19 13:42:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 399
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 399,
        "user_id": 201,
        "astrologer_id": 108,
        "consultation_service_id": 1,
        "is_reiki": 1,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "session_start_time": "2026-11-19 13:38:00",
        "session_end_time": "2026-11-19 13:42:00",
        "actual_duration": 4,
        "session_channel": "agora_call",
        "channel_name": "consultation_399_att1_8d585aa5",
        "call_initiated_at": "2026-11-19 13:38:00",
        "call_accepted_at": "2026-11-19 13:38:00",
        "customer_joined_at": "2026-11-19 13:38:00",
        "astrologer_joined_at": "2026-11-19 13:38:00",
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
        "created_at": "2026-11-19T08:08:00.000000Z",
        "updated_at": "2026-11-19T08:12:00.000000Z",
        "agora": null,
        "astrologerName": "Expert B",
        "astrologer_name": "Expert B",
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer": "<astrologer profile object>",
        "histories": [
            {
                "id": 496,
                "booking_id": 399,
                "action": "session_completed",
                "old_status": "completed",
                "new_status": "completed",
                "performed_by": 193,
                "performed_by_type": "astrologer",
                "reason": "Session completed. Actual duration: 4 mins. Settled ₹700",
                "metadata": {
                    "actual_duration": 4,
                    "session_start_time": "2026-11-19 13:38:00",
                    "session_end_time": "2026-11-19 13:42:00",
                    "astrologer_earning": 700,
                    "commission_amount": 300,
                    "notes": null,
                    "reason": "astrologer_ended"
                },
                "created_at": "2026-11-19T08:12:00.000000Z",
                "updated_at": "2026-11-19T08:12:00.000000Z"
            },
            "... (4 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 125,
                "booking_id": 399,
                "attempt_number": 1,
                "channel_name": "consultation_399_att1_8d585aa5",
                "call_type": "audio",
                "status": "ended",
                "initiated_at": "2026-11-19T08:08:00.000000Z",
                "accepted_at": "2026-11-19T08:08:00.000000Z",
                "customer_joined_at": "2026-11-19T08:08:00.000000Z",
                "astrologer_joined_at": null,
                "connected_at": "2026-11-19T08:08:00.000000Z",
                "ended_at": "2026-11-19T08:12:00.000000Z",
                "duration_seconds": 240,
                "end_reason": "astrologer_ended",
                "agora_events": null,
                "created_at": "2026-11-19T08:08:00.000000Z",
                "updated_at": "2026-11-19T08:12:00.000000Z"
            }
        ]
    }
}
```

**join after explicit End** — `POST /api/joinScheduledSession` (Astrologer JWT (second test astrologer), server time 2026-11-19 13:42:00) → **HTTP 400**

Request:
```json
{
    "booking_id": 399,
    "participant": "astrologer"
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
    "slot_start_datetime": "2026-11-19 13:37:00",
    "slot_end_datetime": "2026-11-19 13:47:00"
}
```


### 4.13 Ringing call: reject, customer hang-up, timeout
**reject incoming call** — `POST /api/rejectScheduledCall` (Astrologer JWT (second test astrologer), server time 2026-11-19 13:43:00) → **HTTP 200**

Request:
```json
{
    "booking_id": 400,
    "attempt_id": 126,
    "reason": "busy"
}
```
Response:
```json
{
    "status": 200,
    "message": "Call attempt rejected successfully. Customer may retry while slot remains eligible.",
    "data": {
        "attempt_id": 126,
        "booking_id": 400,
        "status": "rejected",
        "reason": "busy",
        "session_status": "ready"
    }
}
```

**customer hangs up while ringing (context)** — `POST /api/endScheduledSession` (Customer JWT (context, second test customer), server time 2026-11-19 13:43:30) → **HTTP 200**

Request:
```json
{
    "booking_id": 400,
    "reason": "Session ended by customer"
}
```
Response:
```json
{
    "status": 200,
    "message": "Call attempt ended before connection. Booking remains active.",
    "data": {
        "id": 400,
        "user_id": 201,
        "astrologer_id": 108,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "session_channel": "agora_call",
        "channel_name": null,
        "call_initiated_at": null,
        "call_accepted_at": null,
        "customer_joined_at": null,
        "astrologer_joined_at": null,
        "call_attempts_count": 2,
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
        "created_at": "2026-11-19T08:12:00.000000Z",
        "updated_at": "2026-11-19T08:13:30.000000Z",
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer_name": "Expert B",
        "astrologerName": "Expert B",
        "astrologer_profile_image": "<image_url>",
        "astrologerProfileImage": "<image_url>",
        "profileImage": "<image_url>",
        "profile_image": "<image_url>",
        "astrologerId": 108,
        "user": "<customer profile object>",
        "astrologer": "<astrologer profile object>"
    }
}
```

**incoming calls after customer hang-up** — `POST /api/getIncomingScheduledCalls` (Astrologer JWT (second test astrologer), server time 2026-11-19 13:43:30) → **HTTP 200**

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

**accept after customer hang-up** — `POST /api/acceptScheduledCall` (Astrologer JWT (second test astrologer), server time 2026-11-19 13:43:30) → **HTTP 400**

Request:
```json
{
    "booking_id": 400,
    "attempt_id": 127
}
```
Response:
```json
{
    "status": 400,
    "message": "Cannot accept: Call attempt is no longer ringing (Current status: failed).",
    "attempt_status": "failed"
}
```

**accept after 60 s ringing timeout** — `POST /api/acceptScheduledCall` (Astrologer JWT (second test astrologer), server time 2026-11-19 13:45:05) → **HTTP 400**

Request:
```json
{
    "booking_id": 400,
    "attempt_id": 128
}
```
Response:
```json
{
    "status": 400,
    "message": "Cannot accept: Call attempt has expired.",
    "attempt_status": "unanswered"
}
```


### 4.14 Slot ends after a successful connection
**details: 12 slot ended after connection** — `POST /api/getAppointmentDetails` (Astrologer JWT, server time 2026-11-19 13:47:05) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 396,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "accepted_at": "2026-11-19 13:25:00",
        "rejection_reason": null,
        "session_status": "completed",
        "session_start_time": "2026-11-19 13:37:20",
        "session_end_time": "2026-11-19 13:47:00",
        "actual_duration": 9,
        "session_channel": "agora_video",
        "channel_name": "consultation_396_att1_116c7273",
        "call_initiated_at": "2026-11-19 13:37:00",
        "call_accepted_at": "2026-11-19 13:37:20",
        "customer_joined_at": "2026-11-19 13:37:20",
        "astrologer_joined_at": "2026-11-19 13:42:00",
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
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T08:17:05.000000Z",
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer": "<astrologer profile object>",
        "histories": [
            {
                "id": 502,
                "booking_id": 396,
                "action": "session_completed",
                "old_status": "completed",
                "new_status": "completed",
                "performed_by": null,
                "performed_by_type": "system",
                "reason": "Session completed. Actual duration: 9 mins. Settled ₹700",
                "metadata": {
                    "actual_duration": 9,
                    "session_start_time": "2026-11-19 13:37:20",
                    "session_end_time": "2026-11-19 13:47:00",
                    "astrologer_earning": 700,
                    "commission_amount": 300,
                    "notes": null,
                    "reason": "slot_end"
                },
                "created_at": "2026-11-19T08:17:05.000000Z",
                "updated_at": "2026-11-19T08:17:05.000000Z"
            },
            "... (7 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 124,
                "booking_id": 396,
                "attempt_number": 1,
                "channel_name": "consultation_396_att1_116c7273",
                "call_type": "video",
                "status": "ended",
                "initiated_at": "2026-11-19T08:07:00.000000Z",
                "accepted_at": "2026-11-19T08:07:20.000000Z",
                "customer_joined_at": "2026-11-19T08:07:20.000000Z",
                "astrologer_joined_at": null,
                "connected_at": "2026-11-19T08:07:20.000000Z",
                "ended_at": "2026-11-19T08:17:00.000000Z",
                "duration_seconds": 580,
                "end_reason": "slot_end",
                "agora_events": null,
                "created_at": "2026-11-19T08:07:00.000000Z",
                "updated_at": "2026-11-19T08:17:05.000000Z"
            }
        ]
    }
}
```

**join after slot end** — `POST /api/joinScheduledSession` (Astrologer JWT, server time 2026-11-19 13:47:05) → **HTTP 400**

Request:
```json
{
    "booking_id": 396,
    "participant": "astrologer"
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
    "slot_start_datetime": "2026-11-19 13:37:00",
    "slot_end_datetime": "2026-11-19 13:47:00"
}
```

**leave after slot end** — `POST /api/leaveScheduledSession` (Astrologer JWT, server time 2026-11-19 13:47:05) → **HTTP 200**

Request:
```json
{
    "booking_id": 396
}
```
Response:
```json
{
    "status": 200,
    "message": "Appointment session already completed.",
    "data": {
        "id": 396,
        "user_id": 196,
        "astrologer_id": 111,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "accepted_at": "2026-11-19 13:25:00",
        "rejection_reason": null,
        "session_status": "completed",
        "session_start_time": "2026-11-19 13:37:20",
        "session_end_time": "2026-11-19 13:47:00",
        "actual_duration": 9,
        "session_channel": "agora_video",
        "channel_name": "consultation_396_att1_116c7273",
        "call_initiated_at": "2026-11-19 13:37:00",
        "call_accepted_at": "2026-11-19 13:37:20",
        "customer_joined_at": "2026-11-19 13:37:20",
        "astrologer_joined_at": "2026-11-19 13:42:00",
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
        "created_at": "2026-11-19T07:55:00.000000Z",
        "updated_at": "2026-11-19T08:17:05.000000Z",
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer": "<astrologer profile object>"
    }
}
```

**list: completed** — `POST /api/getPractitionerAppointments` (Astrologer JWT, server time 2026-11-19 13:47:05) → **HTTP 200**

Request:
```json
{
    "astrologer_id": 111,
    "filter": "completed",
    "limit": 50
}
```
Response:
```json
{
    "status": 200,
    "message": "Practitioner appointments retrieved successfully.",
    "total": 6,
    "page": 1,
    "limit": 50,
    "data": [
        {
            "id": 396,
            "user_id": 196,
            "astrologer_id": 111,
            "consultation_service_id": 13,
            "is_reiki": 0,
            "booking_date": "2026-11-19",
            "booking_time": "13:37:00",
            "duration": 10,
            "end_time": "13:47:00",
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
            "accepted_at": "2026-11-19 13:25:00",
            "rejection_reason": null,
            "session_status": "completed",
            "session_start_time": "2026-11-19 13:37:20",
            "session_end_time": "2026-11-19 13:47:00",
            "actual_duration": 9,
            "session_channel": "agora_video",
            "channel_name": "consultation_396_att1_116c7273",
            "call_initiated_at": "2026-11-19 13:37:00",
            "call_accepted_at": "2026-11-19 13:37:20",
            "customer_joined_at": "2026-11-19 13:37:20",
            "astrologer_joined_at": "2026-11-19 13:42:00",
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
            "created_at": "2026-11-19T07:55:00.000000Z",
            "updated_at": "2026-11-19T08:17:05.000000Z",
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
            "slot_start_datetime": "2026-11-19 13:37:00",
            "slot_end_datetime": "2026-11-19 13:47:00",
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
            "astrologer": "<astrologer profile object>",
            "histories": [
                {
                    "id": 502,
                    "booking_id": 396,
                    "action": "session_completed",
                    "old_status": "completed",
                    "new_status": "completed",
                    "performed_by": null,
                    "performed_by_type": "system",
                    "reason": "Session completed. Actual duration: 9 mins. Settled ₹700",
                    "metadata": {
                        "actual_duration": 9,
                        "session_start_time": "2026-11-19 13:37:20",
                        "session_end_time": "2026-11-19 13:47:00",
                        "astrologer_earning": 700,
                        "commission_amount": 300,
                        "notes": null,
                        "reason": "slot_end"
                    },
                    "created_at": "2026-11-19T08:17:05.000000Z",
                    "updated_at": "2026-11-19T08:17:05.000000Z"
                },
                "... (7 items in total, same shape)"
            ]
        },
        "... (other items of this astrologer omitted from the documentation)"
    ],
    "recordList": "<same items as data>"
}
```


### 4.15 Slot ends without a successful connection
**details: 13 slot ended without connection** — `POST /api/getAppointmentDetails` (Astrologer JWT (second test astrologer), server time 2026-11-19 13:47:05) → **HTTP 200**

Request:
```json
{
    "booking_id": 400
}
```
Response:
```json
{
    "status": 200,
    "message": "Booking details retrieved successfully.",
    "data": {
        "id": 400,
        "user_id": 201,
        "astrologer_id": 108,
        "consultation_service_id": 13,
        "is_reiki": 0,
        "booking_date": "2026-11-19",
        "booking_time": "13:37:00",
        "duration": 10,
        "end_time": "13:47:00",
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
        "session_channel": "agora_call",
        "channel_name": "consultation_400_att3_4473e79f",
        "call_initiated_at": "2026-11-19 13:44:00",
        "call_accepted_at": null,
        "customer_joined_at": null,
        "astrologer_joined_at": null,
        "call_attempts_count": 3,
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
        "created_at": "2026-11-19T08:12:00.000000Z",
        "updated_at": "2026-11-19T08:17:05.000000Z",
        "agora": null,
        "astrologerName": "Expert B",
        "astrologer_name": "Expert B",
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
        "slot_start_datetime": "2026-11-19 13:37:00",
        "slot_end_datetime": "2026-11-19 13:47:00",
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
        "astrologer": "<astrologer profile object>",
        "histories": [
            {
                "id": 503,
                "booking_id": 400,
                "action": "missed",
                "old_status": "confirmed",
                "new_status": "confirmed",
                "performed_by": null,
                "performed_by_type": "system",
                "reason": "Appointment marked missed: the session was not connected before the slot ended.",
                "metadata": null,
                "created_at": "2026-11-19T08:17:05.000000Z",
                "updated_at": "2026-11-19T08:17:05.000000Z"
            },
            "... (6 items in total, same shape)"
        ],
        "call_attempts": [
            {
                "id": 126,
                "booking_id": 400,
                "attempt_number": 1,
                "channel_name": "consultation_400_att1_55a3576b",
                "call_type": "audio",
                "status": "rejected",
                "initiated_at": "2026-11-19T08:13:00.000000Z",
                "accepted_at": null,
                "customer_joined_at": null,
                "astrologer_joined_at": null,
                "connected_at": null,
                "ended_at": "2026-11-19T08:13:00.000000Z",
                "duration_seconds": 0,
                "end_reason": "busy",
                "agora_events": null,
                "created_at": "2026-11-19T08:13:00.000000Z",
                "updated_at": "2026-11-19T08:13:00.000000Z"
            },
            "... (3 items in total, same shape)"
        ]
    }
}
```

**list: missed** — `POST /api/getPractitionerAppointments` (Astrologer JWT (second test astrologer), server time 2026-11-19 13:47:05) → **HTTP 200**

Request:
```json
{
    "astrologer_id": 108,
    "filter": "missed",
    "limit": 50
}
```
Response:
```json
{
    "status": 200,
    "message": "Practitioner appointments retrieved successfully.",
    "total": 4,
    "page": 1,
    "limit": 50,
    "data": [
        {
            "id": 400,
            "user_id": 201,
            "astrologer_id": 108,
            "consultation_service_id": 13,
            "is_reiki": 0,
            "booking_date": "2026-11-19",
            "booking_time": "13:37:00",
            "duration": 10,
            "end_time": "13:47:00",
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
            "session_channel": "agora_call",
            "channel_name": "consultation_400_att3_4473e79f",
            "call_initiated_at": "2026-11-19 13:44:00",
            "call_accepted_at": null,
            "customer_joined_at": null,
            "astrologer_joined_at": null,
            "call_attempts_count": 3,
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
            "created_at": "2026-11-19T08:12:00.000000Z",
            "updated_at": "2026-11-19T08:17:05.000000Z",
            "astrologerName": "Expert B",
            "astrologer_name": "Expert B",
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
            "slot_start_datetime": "2026-11-19 13:37:00",
            "slot_end_datetime": "2026-11-19 13:47:00",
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
            "astrologer": "<astrologer profile object>",
            "histories": [
                {
                    "id": 503,
                    "booking_id": 400,
                    "action": "missed",
                    "old_status": "confirmed",
                    "new_status": "confirmed",
                    "performed_by": null,
                    "performed_by_type": "system",
                    "reason": "Appointment marked missed: the session was not connected before the slot ended.",
                    "metadata": null,
                    "created_at": "2026-11-19T08:17:05.000000Z",
                    "updated_at": "2026-11-19T08:17:05.000000Z"
                },
                "... (6 items in total, same shape)"
            ]
        },
        "... (other items of this astrologer omitted from the documentation)"
    ],
    "recordList": "<same items as data>"
}
```


### 4.16 Errors: missing astrologer_id, wrong astrologer, no token
**list: astrologer_id missing** — `POST /api/getPractitionerAppointments` (Astrologer JWT, server time 2026-11-19 13:47:05) → **HTTP 200**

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

**unauth: accept call of another astrologer** — `POST /api/acceptScheduledCall` (Astrologer JWT (second test astrologer), server time 2026-11-19 13:47:05) → **HTTP 403**

Request:
```json
{
    "booking_id": 396,
    "attempt_id": 124
}
```
Response:
```json
{
    "status": 403,
    "message": "Unauthorized: This booking is not assigned to you."
}
```

**unauth: incoming without token** — `POST /api/getIncomingScheduledCalls` (no Authorization header, server time 2026-11-19 13:47:05) → **HTTP 401**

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

## 5. Notifications received by the Astrologer app

Common format: `notification` block (title/body) + `data` {`title`, `description`, `click_action`, `body`}; **`data.body`
is a JSON string** — decode it; `bookingId` (int) is inside it. Android channel `high_importance_notifications`, sound
`app_sound`. Route on `event`.

| Type | event | Astrologer receives? | App action |
|---|---|---|---|
| 33 | `consultation_requested` | yes | refresh lists; open booking (Accept/Reject) |
| 34 | `consultation_accepted` | **no** (Customer only) | — |
| 34 | `consultation_rescheduled` | yes | refresh; booking is pending again (accept/reject) |
| 34 | `consultation_cancelled` | yes | refresh; close any call UI for this booking |
| 35 | `consultation_reminder` (T-10) | yes | refresh booking |
| 35 | `consultation_starting` (T-0) | yes | refresh; keep app ready for the incoming call |
| 36 | `incoming_call` | yes | **open the full-screen / CallKit incoming-call UI** (`attempt_id`, `channel_name`, `call_type`, `ringing_timeout`) |
| 37 | `call_accepted` | **no** (Customer only) | — |
| 37 | `call_declined` | **no** (Customer only) | — |
| 37 | `call_cancelled` | **does not exist** | close the incoming UI on your own countdown / `getIncomingScheduledCalls` |
| 37 | `call_missed` | yes | **close the incoming-call UI**; refresh |
| 38 | `session_connected` | yes | update the active call UI (timer to `sessionEndAt`) |
| 38 | `session_ended` | yes | **close the active call UI, leave Agora**, refresh |
| 39 | `consultation_completed` | yes | close call UI if open; refresh (earning credited) |
| 39 | `consultation_missed` | yes | close any call UI; refresh |

Incoming call is currently a visible notification (`CONSULT_INCOMING_CALL_DATA_ONLY=false`). When that switch is turned
on, type 36 is sent data-only (no `notification` block, Android TTL = ringing timeout) for full-screen UI from the background.

### 33 consultation_requested
Title: `New Consultation Booking` · Android channel: `high_importance_notifications` · (payload built by the same ConsultationNotifier call that bookConsultation makes)

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 33,
    "event": "consultation_requested",
    "bookingId": 396,
    "booking_id": 396,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 111,
    "astrologerName": "Expert Name",
    "customerName": "Customer Name",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "pending",
    "description": "Customer Name booked a 10-min Consultation session for 19 Nov, 01:37 PM. Please accept or reject."
}
```

### 34 consultation_rescheduled
Title: `Consultation Booking Rescheduled` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 34,
    "event": "consultation_rescheduled",
    "bookingId": 398,
    "booking_id": 398,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 111,
    "astrologerName": "Expert Name",
    "customerName": "Customer Name",
    "bookingDate": "21 Nov, 01:37 PM",
    "slotStart": "2026-11-21 13:37:00",
    "duration": 10,
    "status": "pending",
    "description": "Appointment #398 has been rescheduled to 21 Nov 2026, 01:37 PM. Please accept or reject."
}
```

### 34 consultation_cancelled
Title: `Consultation Booking Cancelled` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 34,
    "event": "consultation_cancelled",
    "bookingId": 398,
    "booking_id": 398,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 111,
    "astrologerName": "Expert Name",
    "customerName": "Customer Name",
    "bookingDate": "21 Nov, 01:37 PM",
    "slotStart": "2026-11-21 13:37:00",
    "duration": 10,
    "status": "cancelled",
    "description": "Appointment #398 for 2026-11-21 has been cancelled (Plans changed)."
}
```

### 35 consultation_reminder
Title: `Consultation Session Reminder` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 35,
    "event": "consultation_reminder",
    "bookingId": 396,
    "booking_id": 396,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 111,
    "astrologerName": "Expert Name",
    "customerName": "Customer Name",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "upcoming",
    "minutesBefore": 10,
    "description": "Your Consultation session with Customer Name starts at 01:37 PM."
}
```

### 35 consultation_starting
Title: `Consultation Session Starting Now` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 35,
    "event": "consultation_starting",
    "bookingId": 396,
    "booking_id": 396,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 111,
    "astrologerName": "Expert Name",
    "customerName": "Customer Name",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "ready",
    "description": "Your Consultation session with Customer Name is starting. Keep the app ready to receive the call."
}
```

### 36 incoming_call
Title: `Incoming Consultation Call` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 36,
    "event": "incoming_call",
    "bookingId": 396,
    "booking_id": 396,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 111,
    "astrologerName": "Expert Name",
    "customerName": "Customer Name",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "ringing",
    "legacyType": "incoming_scheduled_call",
    "notification_id": "call_396_att1",
    "channel_name": "consultation_396_att1_116c7273",
    "call_type": "video",
    "callType": "video",
    "customer_name": "Customer Name",
    "customer_id": 196,
    "service_name": "Consultation",
    "attempt_id": 124,
    "attempt": 1,
    "ringing_timeout": 60,
    "tokenExpiresAt": 1795076280,
    "description": "Incoming Consultation call from Customer Name"
}
```

### 37 call_missed
Title: `Missed Consultation Call` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 37,
    "event": "call_missed",
    "bookingId": 400,
    "booking_id": 400,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 108,
    "astrologerName": "Expert B",
    "customerName": "Customer B",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "ready",
    "attempt_id": 128,
    "description": "You missed a Consultation call from Customer B."
}
```

### 38 session_connected
Title: `Consultation Session Connected` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 38,
    "event": "session_connected",
    "bookingId": 396,
    "booking_id": 396,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 111,
    "astrologerName": "Expert Name",
    "customerName": "Customer Name",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "in_progress",
    "legacyType": "session_timer_started",
    "session_start_time": "2026-11-19 13:37:20",
    "sessionEndAt": "2026-11-19 13:47:00",
    "description": "You are connected with Customer Name. The session timer is running."
}
```

### 38 session_ended (slot end)
Title: `Consultation Session Ended` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 38,
    "event": "session_ended",
    "bookingId": 396,
    "booking_id": 396,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 111,
    "astrologerName": "Expert Name",
    "customerName": "Customer Name",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "completed",
    "endReason": "slot_end",
    "description": "Your Consultation session with Customer Name has ended."
}
```

### 38 session_ended (explicit End)
Title: `Reiki Session Ended` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 38,
    "event": "session_ended",
    "bookingId": 399,
    "booking_id": 399,
    "isReiki": 1,
    "serviceName": "Reiki",
    "astrologerId": 108,
    "astrologerName": "Expert B",
    "customerName": "Customer B",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "completed",
    "endReason": "astrologer_ended",
    "description": "Your Reiki session with Customer B has ended."
}
```

### 39 consultation_completed
Title: `Consultation Session Completed` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 39,
    "event": "consultation_completed",
    "bookingId": 396,
    "booking_id": 396,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 111,
    "astrologerName": "Expert Name",
    "customerName": "Customer Name",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "completed",
    "description": "Appointment #396 completed. ₹700 credited to your wallet."
}
```

### 39 consultation_missed
Title: `Consultation Session Missed` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 39,
    "event": "consultation_missed",
    "bookingId": 400,
    "booking_id": 400,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 108,
    "astrologerName": "Expert B",
    "customerName": "Customer B",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "missed",
    "description": "Your Consultation session with Customer B scheduled for 19 Nov, 01:37 PM was missed."
}
```


### Customer-only events (for reference; the Astrologer app does not receive them)
34 `consultation_accepted`:
Title: `Consultation Booking Accepted` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 34,
    "event": "consultation_accepted",
    "bookingId": 396,
    "booking_id": 396,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 111,
    "astrologerName": "Expert Name",
    "customerName": "Customer Name",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "upcoming",
    "description": "Expert Name has accepted your Consultation appointment for 19 Nov 2026, 01:37 PM."
}
```

37 `call_accepted`:
Title: `Call Accepted` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 37,
    "event": "call_accepted",
    "bookingId": 396,
    "booking_id": 396,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 111,
    "astrologerName": "Expert Name",
    "customerName": "Customer Name",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "ringing",
    "legacyType": "scheduled_call_accepted",
    "attempt_id": 124,
    "channel_name": "consultation_396_att1_116c7273",
    "description": "Expert Name accepted your call. Connecting now."
}
```

37 `call_declined`:
Title: `Call Declined` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 37,
    "event": "call_declined",
    "bookingId": 400,
    "booking_id": 400,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 108,
    "astrologerName": "Expert B",
    "customerName": "Customer B",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "ready",
    "legacyType": "scheduled_call_rejected",
    "attempt_id": 126,
    "description": "Expert B was unable to take your call. You can try again within your slot."
}
```

37 `call_unanswered`:
Title: `No Answer` · Android channel: `high_importance_notifications`

`data.body` (sent as a JSON string; decoded):
```json
{
    "notificationType": 37,
    "event": "call_unanswered",
    "bookingId": 400,
    "booking_id": 400,
    "isReiki": 0,
    "serviceName": "Consultation",
    "astrologerId": 108,
    "astrologerName": "Expert B",
    "customerName": "Customer B",
    "bookingDate": "19 Nov, 01:37 PM",
    "slotStart": "2026-11-19 13:37:00",
    "duration": 10,
    "status": "ready",
    "attempt_id": 128,
    "description": "Expert B did not answer. You can try again within your slot."
}
```


---

## 6. Source files inspected

- `routes/api.php`
- `app/Http/Controllers/API/User/ConsultationBookingController.php` — `getPractitionerAppointments`, `acceptConsultationBooking`, `rejectConsultationBooking`, `getAppointmentDetails`, `getSessionAvailability`, `initiateScheduledSession`, `getIncomingScheduledCalls`, `getScheduledCallDetails`, `acceptScheduledCall`, `rejectScheduledCall`, `joinScheduledSession`, `leaveScheduledSession`, `endScheduledSession`, `settleIfSlotEnded`, `markMissedAtSlotEnd`, `completeSessionAtSlotEnd`, `finalizeConnectedSession`, `rejectJoinOutsideSlot`, `isLeaveRequest`, `notifyRingingTimeout`
- `app/Http/Controllers/API/Astrologer/AstrologerController.php` — `getAstrologerConsultationBookings` (legacy list: no filters/paging, its `progress_status` assumes a 1-hour session — use `getPractitionerAppointments`)
- `app/Models/ConsultationBooking.php` — `computeSessionState`, status / `can_rejoin` accessors, `sessionTokenExpiresAt`, `checkAndMarkMissed`
- `app/Services/ConsultationNotifier.php` (events, recipients, payload), `app/services/FCMService.php` (FCM message format), `config/consultation.php` (types 33–39, channel, data-only switch)
- `app/AgoraToken/RtcTokenBuilder.php` (RTC token, publisher role)
- `app/Console/Commands/SendConsultationReminders.php`, `app/Console/Commands/ProcessConsultationSessions.php`
- `app/Http/Middleware/ApiAuthenticate.php` (`api.auth`)
