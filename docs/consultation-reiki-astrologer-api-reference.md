# Consultation & Reiki: Astrologer App API Reference

Source of truth: `routes/api.php`, `ConsultationBookingController`, `API\Astrologer\AstrologerController`,
`ConsultationNotifier`, `FCMService` and the `consultation:*` commands, as deployed on 2026-11-18.
Every example below was **captured from the real endpoints** inside a database transaction that was rolled back,
with FCM faked (no notification, call or payment was made). Tokens, Agora App ID, names and images are
placeholders. Long objects are shortened with `"..."`.

Consultation and Reiki share one booking system: table `consultation_bookings`, field `is_reiki`
(0 = Consultation, 1 = Reiki). The Customer-side reference is
`storage/app/handoff/consultation-reiki-customer-api-reference.md`.

> **Status:** this documents the backend **as it is today**. Section 11 lists defects found in this audit and the
> proposed fixes, which are **not yet applied** and await approval. Items marked ⚠️ will change when those fixes
> are applied.

---

## 0. Conventions

| Item | Value |
|---|---|
| Base URL | `https://astroremedys.com/api/` |
| Method | `POST` (some also accept `GET`, as noted) |
| Headers | `Content-Type: application/json`, `Accept: application/json`, `Authorization: Bearer <astrologer JWT>` |
| JWT | The token from the Astrologer login (`users.id` of the Astrologer account). Always send it. |
| Astrologer IDs | `astrologerId` / `astrologer_id` = `astrologers.id` (e.g. 111). The user ID (`astrologers.userId`, e.g. 200) is only used for FCM and the wallet. |
| Time zone | IST (Asia/Kolkata). `booking_date` `YYYY-MM-DD`, `booking_time` `HH:mm[:ss]`. `tokenExpiresAt` is Unix seconds. |

**Check `status` in the body, not only the HTTP code.** Some errors come back as HTTP 200 with `"status": 400`.

Error shapes:
```json
{ "status": 400, "message": "Human-readable reason" }
{ "message": "Unauthenticated", "status": 401 }          // routes protected by api.auth, missing/invalid JWT
```

Authentication by endpoint:

| Endpoint | Route middleware | Owner check today |
|---|---|---|
| acceptConsultationBooking, rejectConsultationBooking, respondAppointment, practitionerAccept/RejectAppointment | `api.auth` | **enforced** (403 if not your booking) |
| getIncomingScheduledCalls, getScheduledCallDetails, acceptScheduledCall, rejectScheduledCall | `api.auth` | **enforced** |
| joinScheduledSession, endScheduledSession | none (checked in code) | **enforced** (401 without token, 403 if not a party) |
| getAstrologerConsultationBookings | `api.auth` | log-only ⚠️ |
| getPractitionerAppointments, getAppointmentDetails, rescheduleAppointment, cancelAppointment | none | log-only ⚠️ (`CONSULT_REQUIRE_AUTH=false`) |

"Log-only" means a wrong or missing token is logged but the request still succeeds. When enforcement is switched
on, these return 401/403/404, so **always send the JWT and only your own `astrologer_id`**.

---

## 1. Booking lists

### 1.1 `POST getPractitionerAppointments` (recommended)
```json
{ "astrologer_id": 111, "filter": "pending", "is_reiki": 1, "page": 1, "limit": 15 }
```
| Param | Rule |
|---|---|
| `astrologer_id` (alias `astrologerId`) | ⚠️ **currently required.** With only the JWT the endpoint answers `{"status":400,"message":"astrologer_id is required."}`. Send your own `astrologers.id`. |
| `filter` | `pending` \| `upcoming` \| `completed` \| `cancelled` \| `missed` \| `all` (default). Anything else → `{"status":400,"message":"The selected filter is invalid."}` (HTTP 200). |
| `is_reiki` | `0` / `1`; omit for both |
| `page`, `limit` | default 1 / 15 |

What each tab returns:

| Tab | `filter` | Server condition |
|---|---|---|
| Pending requests | `pending` | `practitioner_acceptance = pending`, status not cancelled/completed/failed |
| Upcoming | `upcoming` | accepted, `booking_date >= today`, not cancelled/completed/failed, session not completed/missed (includes today's ready/ringing/in-progress) |
| Completed | `completed` | `status = completed` or `session_status = completed` |
| Missed | `missed` | `session_status = missed` |
| Cancelled | `cancelled` | `status = cancelled`. **Includes rejected bookings.** |
| Rejected | ⚠️ *no filter today*: use `cancelled` and keep items with `practitioner_acceptance == "rejected"` (`booking_status == "rejected"`) |

Response (HTTP 200):
```json
{ "status": 200, "message": "Practitioner appointments retrieved successfully.",
  "total": 3, "page": 1, "limit": 15,
  "data": [ { "...": "booking object (section 3)" } ],
  "recordList": [ "same as data" ] }
```
Note: opening this list also updates data. Bookings whose window has closed are marked `missed`, and bookings whose
window just opened are set to `ready`.

### 1.2 `POST getAstrologerConsultationBookings` (legacy, `api.auth`)
`{ "astrologerId": 111 }` returns **all** bookings in `recordList` (no filter, no paging), each with an extra
`progress_status` ("Not Started" / "In Progress" / "Completed"). `progress_status` assumes a 1-hour session and
marks past bookings "Completed" even if missed or cancelled, so **do not use it**. Use `booking_status` or
endpoint 1.1. Missing `astrologerId` → HTTP 400 `{"error":{"astrologerId":["..."]},"status":400}`.

### 1.3 `POST getAppointmentDetails`
```json
{ "booking_id": 245 }          // aliases: bookingId, id
```
```json
{ "status": 200, "message": "Booking details retrieved successfully.",
  "data": { "...": "booking object (section 3)",
            "agora": { "appId": "<agora_app_id>", "channelName": "consultation_249_att1_7400e45c", "token": "<agora_rtc_token>", "uid": 500111 },
            "call_attempts": [ { "id": 71, "attempt_number": 1, "channel_name": "...", "call_type": "video", "status": "connected",
                                 "initiated_at": "...", "accepted_at": "...", "connected_at": "...", "ended_at": null, "end_reason": null } ],
            "histories": [ { "action": "accepted", "performed_by_type": "astrologer", "reason": "...", "created_at": "..." } ] } }
```
`agora` is present only for the booking's own Astrologer/Customer while a channel exists and the slot has not
ended. Use it to **re-join after an app restart** (section 6.6). Errors: 400 `Booking ID is required.`, 404 `Booking not found.`

---

## 2. Booking actions

### 2.1 `POST acceptConsultationBooking` (`api.auth`)
Aliases: `practitionerAcceptAppointment`, `respondAppointment` with `"action": "accept"`.
```json
{ "booking_id": 245 }
```
```json
{ "status": 200, "message": "Consultation booking accepted successfully.",
  "data": { "id": 245, "practitioner_acceptance": "accepted", "accepted_at": "2026-11-18 11:49:26", "status": "confirmed",
            "booking_status": "upcoming", "availability_state": "too_early", "...": "booking object" } }
```
Customer gets **Type 34 `consultation_accepted`**.

| HTTP | message |
|---|---|
| 401 | `Unauthenticated` |
| 400 | `The booking_id field is required and must be a valid integer.` |
| 404 | `Consultation booking not found.` |
| 403 | `Unauthorized: This appointment is not assigned to you.` |
| 400 | `Cannot accept: This Consultation appointment has already been accepted.` / `...already been rejected.` |
| 400 | `Cannot accept: This appointment is already cancelled\|completed\|failed.` / `Cannot accept: This session is already completed\|missed.` |

### 2.2 `POST rejectConsultationBooking` (`api.auth`)
Aliases: `practitionerRejectAppointment`, `respondAppointment` with `"action": "reject"`.
```json
{ "booking_id": 244, "reason": "Not available" }        // reason required (alias rejection_reason)
```
```json
{ "status": 200, "message": "Reiki booking rejected successfully. ₹1180 refunded to user wallet.",
  "data": { "id": 244, "is_reiki": 1, "status": "cancelled", "practitioner_acceptance": "rejected", "rejection_reason": "Not available",
            "session_status": "cancelled", "cancelled_by": "astrologer", "refund_amount": "1180.00", "refund_status": "refunded",
            "refund_method": "wallet", "refund_txn_id": "REF-UBFJBOSLWN", "booking_status": "rejected", "...": "booking object" } }
```
The Customer is refunded in full to the wallet and gets **Type 34 `consultation_rejected`**.
Errors: 400 `Rejection reason is required.`, 400 `Cannot reject an appointment that has already been accepted.`
(after accepting, use cancel), 400 `Cannot reject: This ... appointment has already been rejected.`, 401/403/404 as in 2.1.

`respondAppointment` with any other `action` → 400 `Invalid action specified. Must be accept or reject.`

### 2.3 `POST rescheduleAppointment`
```json
{ "booking_id": 246, "new_date": "2026-11-21", "new_time": "15:00", "reason": "Clash" }
```
```json
{ "status": 200, "message": "Appointment rescheduled successfully.",
  "data": { "id": 246, "booking_date": "2026-11-21", "booking_time": "15:00:00", "practitioner_acceptance": "pending",
            "booking_status": "pending", "...": "booking object" } }
```
Both parties get **Type 34 `consultation_rescheduled`**. The Astrologer's text says "... Please accept or reject."
⚠️ Current behaviour (see section 11): the booking goes back to `pending` even when **the Astrologer** reschedules,
so the Astrologer must accept again. A past date/time is accepted, and rescheduling a missed booking leaves it `missed`.
Errors: `Cannot reschedule an appointment that is <status>.`, `Cannot reschedule a session that is currently in progress.`,
`The selected new time slot is not available for this practitioner.` (all HTTP 200 / status 400), 404 `Booking not found.`

### 2.4 `POST cancelAppointment` (alias `cancelConsultationBooking`)
```json
{ "booking_id": 247, "reason": "Emergency" }            // reason required, min 3 chars
```
```json
{ "status": 200, "message": "Appointment cancelled successfully. ₹1180 refunded to user wallet.",
  "data": { "id": 247, "status": "cancelled", "session_status": "cancelled", "cancelled_by": "astrologer",
            "cancellation_reason": "Emergency", "refund_amount": "1180.00", "refund_status": "refunded", "booking_status": "cancelled", "...": "..." } }
```
Paid bookings are fully refunded to the Customer. Both parties get **Type 34 `consultation_cancelled`**.
Errors: 400 `The reason field must be at least 3 characters.`, `Appointment is already cancelled.`,
`Cannot cancel an appointment that is already completed.`, `A session in progress can only be cancelled by an administrator.`,
403 `Unauthorized: This appointment is not assigned to you.`

---

## 3. Booking object and status values

Same object as the Customer reference (section 1 there). Main fields for the Astrologer UI:

| Field | Values / use |
|---|---|
| `id`, `is_reiki`, `service_name`, `duration`, `booking_date`, `booking_time`, `slot_start_datetime`, `slot_end_datetime` | display |
| `booking_status` ⭐ | `pending` (needs accept/reject) · `upcoming` · `ready` (window open, wait for the Customer's call) · `ringing` · `in_progress` · `completed` · `missed` · `rejected` · `cancelled` |
| `status` | raw: `confirmed` · `completed` · `cancelled` · `failed` |
| `practitioner_acceptance` | `pending` · `accepted` · `rejected` |
| `session_status` | raw: `pending` · `ready` · `ringing` · `in_progress` · `completed` · `missed` · `cancelled` |
| `availability_state` | `pending_acceptance` · `too_early` · `ready` · `ringing` · `ongoing` · `completed` · `expired` · `missed` · `cancelled` |
| `is_ringing`, `is_ongoing`, `expect_incoming_call` | call state flags |
| `astrologer_earning`, `settlement_status` | earning after completion (`settled`) |
| `user` | Customer `{id, name, profile, ...}` |
| `session_message` | Customer-oriented text (for example "You can initiate the call"), so build Astrologer text from `booking_status` |

**Only the Customer starts the call.** The Astrologer never calls `initiateScheduledSession`; they receive it (section 6).

Timing (systemflag, current): call window opens 5 min before the slot; late grace 15 min; ringing timeout **60 s**;
max **5** call attempts per booking; Agora token expires at **slot end + 60 s**.

---

## 4. Notifications (FCM)

### 4.1 Format
Visible message (all events, including the incoming call today):
```json
{
  "token": "<device_fcm_token>",
  "notification": { "title": "New Consultation Booking", "body": "<description>" },
  "data": { "title": "New Consultation Booking", "description": "<description>",
            "click_action": "FLUTTER_NOTIFICATION_CLICK",
            "body": "{\"notificationType\":33,\"event\":\"consultation_requested\",\"bookingId\":234, ... }" },
  "android": { "priority": "high", "notification": { "sound": "app_sound", "channel_id": "high_importance_notifications" } },
  "apns": { "payload": { "aps": { "sound": "app_sound.wav" } } }
}
```
- **`data.body` is always a JSON string**, so call `jsonDecode(message.data['body'])`.
- `bookingId` (and `booking_id`) is inside the decoded `data.body`, as an int.
- Route on `event`. `notificationType` groups events (33–39). Types 1/2 (instant call/chat) and 31/32 (Puja) are other features.
- Sent only after the database commit, to the Astrologer account's active device tokens (`deviceDetails`), at most once per event.

Incoming call when `CONSULT_INCOMING_CALL_DATA_ONLY=true` (⚠️ currently **false**; switch on only after the new app is released):
```json
{
  "token": "<device_fcm_token>",
  "data": { "title": "Incoming Consultation Call", "description": "Incoming Consultation call from Customer Name",
            "click_action": "FLUTTER_NOTIFICATION_CLICK", "body": "{\"notificationType\":36,\"event\":\"incoming_call\", ... }" },
  "android": { "priority": "high", "ttl": "60s" },
  "apns": { "headers": { "apns-priority": "5", "apns-push-type": "background" }, "payload": { "aps": { "content-available": 1 } } }
}
```

### 4.2 Events the Astrologer receives

| Type | event | Trigger | Navigation params (in `data.body`) |
|---|---|---|---|
| 33 | `consultation_requested` | Customer booked | `bookingId`, `isReiki` → booking details with Accept/Reject |
| 34 | `consultation_rescheduled` | booking rescheduled | `bookingId` → details (needs accept) |
| 34 | `consultation_cancelled` | booking cancelled | `bookingId` → details |
| 35 | `consultation_reminder` | T-10 (cron) | `bookingId`, `minutesBefore` |
| 35 | `consultation_starting` | T-0 (cron) | `bookingId` |
| 36 | `incoming_call` | Customer started the call | `bookingId`, `attempt_id`, `channel_name`, `call_type`, `customer_name`, `customer_id`, `service_name`, `ringing_timeout`, `tokenExpiresAt` → incoming-call screen |
| 37 | `call_missed` | not answered in 60 s (cron, poll or late accept) | `bookingId`, `attempt_id` → dismiss the call screen |
| 38 | `session_connected` | both joined Agora | `bookingId`, `session_start_time`, `sessionEndAt` → in-call timer |
| 38 | `session_ended` | manual end or slot end | `bookingId`, `endReason` → leave Agora |
| 39 | `consultation_completed` | completed and settled | `bookingId` (text includes the credited amount) |
| 39 | `consultation_missed` | never connected by window close | `bookingId` |

Sent to the **Customer only**, not the Astrologer: Type 34 `consultation_booked` / `consultation_accepted` /
`consultation_rejected`, and Type 37 `call_accepted` / `call_declined` / `call_unanswered`.
⚠️ When the Customer hangs up while ringing, **no event is sent today** (fix F1 adds Type 37 `call_cancelled`).

### 4.3 Expected behaviour by app state

| State | Visible events (33–35, 37–39) | Type 36 incoming call |
|---|---|---|
| Foreground | FCM does not display them: show a local notification on `high_importance_notifications` with `app_sound` and refresh the list/details | show the full-screen incoming-call UI immediately |
| Background | the system shows the notification; tap → `onMessageOpenedApp` → booking details | today: a normal notification (tap opens the app → `getIncomingScheduledCalls`). With data-only on: background handler → full-screen call UI |
| Terminated | the system shows it; tap → `getInitialMessage` → booking details | same as background. iOS ringing from a killed app needs PushKit/VoIP (not provided) |

### 4.4 Captured `data.body` examples (Astrologer)

**33 consultation_requested**: "New Consultation Booking"
```json
{"notificationType":33,"event":"consultation_requested","bookingId":234,"booking_id":234,"isReiki":0,"serviceName":"Consultation","astrologerId":111,"astrologerName":"Expert Name","customerName":"Customer Name","bookingDate":"19 Nov, 10:00 AM","slotStart":"2026-11-19 10:00:00","duration":10,"status":"pending","description":"Customer Name booked a 10-min Consultation session for 19 Nov, 10:00 AM. Please accept or reject."}
```
**34 consultation_rescheduled**: "Consultation Booking Rescheduled"
```json
{"notificationType":34,"event":"consultation_rescheduled","bookingId":234,"booking_id":234,"isReiki":0,"serviceName":"Consultation","astrologerId":111,"astrologerName":"Expert Name","customerName":"Customer Name","bookingDate":"20 Nov, 10:00 AM","slotStart":"2026-11-20 10:00:00","duration":10,"status":"pending","description":"Appointment #234 has been rescheduled to 20 Nov 2026, 10:00 AM. Please accept or reject."}
```
**34 consultation_cancelled**: "Consultation Booking Cancelled"
```json
{"notificationType":34,"event":"consultation_cancelled","bookingId":234,"booking_id":234,"isReiki":0,"serviceName":"Consultation","astrologerId":111,"astrologerName":"Expert Name","customerName":"Customer Name","bookingDate":"20 Nov, 10:00 AM","slotStart":"2026-11-20 10:00:00","duration":10,"status":"cancelled","description":"Appointment #234 for 2026-11-20 has been cancelled (Plans changed)."}
```
**35 consultation_reminder**: "Consultation Session Reminder"
```json
{"notificationType":35,"event":"consultation_reminder","bookingId":252,"booking_id":252,"isReiki":0,"serviceName":"Consultation","astrologerId":111,"astrologerName":"Expert Name","customerName":"Customer Name","bookingDate":"18 Nov, 11:57 AM","slotStart":"2026-11-18 11:57:00","duration":10,"status":"upcoming","minutesBefore":10,"description":"Your Consultation session with Customer Name starts at 11:57 AM."}
```
**35 consultation_starting**: "Reiki Session Starting Now"
```json
{"notificationType":35,"event":"consultation_starting","bookingId":250,"booking_id":250,"isReiki":1,"serviceName":"Reiki","astrologerId":111,"astrologerName":"Expert Name","customerName":"Customer Name","bookingDate":"18 Nov, 11:48 AM","slotStart":"2026-11-18 11:48:00","duration":10,"status":"ready","description":"Your Reiki session with Customer Name is starting. Keep the app ready to receive the call."}
```
**36 incoming_call**: "Incoming Reiki Call"
```json
{"notificationType":36,"event":"incoming_call","bookingId":250,"booking_id":250,"isReiki":1,"serviceName":"Reiki","astrologerId":111,"astrologerName":"Expert Name","customerName":"Customer Name","bookingDate":"18 Nov, 11:48 AM","slotStart":"2026-11-18 11:48:00","duration":10,"status":"ringing","legacyType":"incoming_scheduled_call","notification_id":"call_250_att3","channel_name":"consultation_250_att3_14c1cb16","call_type":"audio","callType":"audio","customer_name":"Customer Name","customer_id":196,"service_name":"Reiki","attempt_id":74,"attempt":3,"ringing_timeout":60,"tokenExpiresAt":1794983340,"description":"Incoming Reiki call from Customer Name"}
```
**37 call_missed**: "Missed Reiki Call"
```json
{"notificationType":37,"event":"call_missed","bookingId":250,"booking_id":250,"isReiki":1,"serviceName":"Reiki","astrologerId":111,"astrologerName":"Expert Name","customerName":"Customer Name","bookingDate":"18 Nov, 11:48 AM","slotStart":"2026-11-18 11:48:00","duration":10,"status":"ready","attempt_id":74,"description":"You missed a Reiki call from Customer Name."}
```
**38 session_connected**: "Consultation Session Connected"
```json
{"notificationType":38,"event":"session_connected","bookingId":238,"booking_id":238,"isReiki":0,"serviceName":"Consultation","astrologerId":111,"astrologerName":"Expert Name","customerName":"Customer Name","bookingDate":"17 Nov, 11:52 PM","slotStart":"2026-11-17 23:52:00","duration":10,"status":"in_progress","legacyType":"session_timer_started","session_start_time":"2026-11-17 23:53:51","sessionEndAt":"2026-11-18 00:02:00","description":"You are connected with Customer Name. The session timer is running."}
```
**38 session_ended**: "Consultation Session Ended"
```json
{"notificationType":38,"event":"session_ended","bookingId":251,"booking_id":251,"isReiki":0,"serviceName":"Consultation","astrologerId":111,"astrologerName":"Expert Name","customerName":"Customer Name","bookingDate":"18 Nov, 11:34 AM","slotStart":"2026-11-18 11:34:00","duration":10,"status":"completed","endReason":"slot_end","description":"Your Consultation session with Customer Name has ended."}
```
**39 consultation_completed**: "Consultation Session Completed"
```json
{"notificationType":39,"event":"consultation_completed","bookingId":251,"booking_id":251,"isReiki":0,"serviceName":"Consultation","astrologerId":111,"astrologerName":"Expert Name","customerName":"Customer Name","bookingDate":"18 Nov, 11:34 AM","slotStart":"2026-11-18 11:34:00","duration":10,"status":"completed","description":"Appointment #251 completed. ₹700 credited to your wallet."}
```
**39 consultation_missed**: "Consultation Session Missed"
```json
{"notificationType":39,"event":"consultation_missed","bookingId":253,"booking_id":253,"isReiki":0,"serviceName":"Consultation","astrologerId":111,"astrologerName":"Expert Name","customerName":"Customer Name","bookingDate":"18 Nov, 11:09 AM","slotStart":"2026-11-18 11:09:00","duration":10,"status":"missed","description":"Your Consultation session with Customer Name scheduled for 18 Nov, 11:09 AM was missed."}
```

---

## 5. Agora rules

| Rule | Value |
|---|---|
| App ID / channel / token | always from the API response: `agora.appId`, `agora.channelName`, `agora.token` |
| Astrologer UID | **`astrologer_id + 500000`** (e.g. 111 → `500111`), returned as `agora.uid`. Join with exactly that UID. |
| Customer UID | Customer `user_id` (e.g. 196) |
| Channel | `consultation_{bookingId}_att{attempt}_{random}`: a new channel per call attempt |
| Token expiry | `tokenExpiresAt` = slot end + 60 s (Unix). **Do not renew.** On `onTokenPrivilegeWillExpire` / `onRequestToken`, leave the channel. |
| Session end | `session_end_at` (from `acceptScheduledCall`) / `sessionEndAt` (push): stop the timer and leave |
| Fresh credentials | `getAppointmentDetails` / `getScheduledCallDetails` return a newly generated token for the current channel, but only for the booking's own Astrologer |
| Connection is recorded by | `joinScheduledSession` (and the signed Agora webhook if configured; `AGORA_WEBHOOK_SECRET` is currently not set, so the webhook refuses all requests) |

---

## 6. Scheduled call APIs (Astrologer side)

### 6.1 Receive the incoming call
Push **Type 36 `incoming_call`** (section 4.4). On app launch or resume, and when a push may have been missed:

`POST getIncomingScheduledCalls` (also `GET`; `api.auth`)
```json
{}                                               // all ringing calls for this Astrologer
{ "booking_id": 249 }                            // one booking
{ "booking_id": 249, "attempt_id": 71 }          // one attempt
```
List response:
```json
{ "status": 200, "message": "Incoming scheduled calls retrieved successfully.", "total": 1,
  "data": { "attempt_id": 71, "booking_id": 249, "status": "ringing", "is_reiki": 0, "service_type": "consultation",
            "service_name": "Palmistry", "call_type": "video", "call_type_numeric": 11, "callType": "video",
            "is_video": true, "is_audio": false, "expires_in_seconds": 60,
            "channel_name": "consultation_249_att1_7400e45c",
            "customer": { "id": 196, "name": "Customer Name", "profile": "<image_url>" } },
  "calls": [ { "...": "same item; all ringing calls" } ] }
```
No ringing call: `{"status":200,"message":"Incoming scheduled calls retrieved successfully.","total":0,"data":null,"calls":[]}`.
Single booking/attempt: `"message": "Incoming scheduled call retrieved successfully."` with `data` = the item.
Calls older than the 60 s timeout are marked unanswered by this call and are not returned (the Customer then gets
`call_unanswered` and the Astrologer `call_missed`). Errors: 401 `Unauthenticated`; with ids: 404 `Associated
consultation booking not found.`, 403 `Unauthorized: This booking attempt is not assigned to you.`, 400
`Call attempt is no longer ringing or has expired.`

### 6.2 Accept: `POST acceptScheduledCall` (`api.auth`)
```json
{ "booking_id": 249, "attempt_id": 71 }
```
```json
{ "status": 200, "message": "Call attempt accepted successfully.",
  "data": { "attempt_id": 71, "booking_id": 249, "status": "accepted", "channel_name": "consultation_249_att1_7400e45c",
            "call_type": "video", "call_type_numeric": 11, "callType": "video", "is_video": true, "is_audio": false,
            "agora": { "appId": "<agora_app_id>", "channelName": "consultation_249_att1_7400e45c", "token": "<agora_rtc_token>",
                       "uid": 500111, "tokenExpiresAt": 1794983340 },
            "session_end_at": "2026-11-18 11:58:00" } }
```
Customer gets **Type 37 `call_accepted`**. Then join Agora with `data.agora` and, **after `onJoinChannelSuccess`**,
call `joinScheduledSession` (6.4).

| HTTP | message |
|---|---|
| 401 | `Unauthenticated` |
| 403 | `Unauthorized: This booking is not assigned to you.` |
| 400 | `Cannot accept: Call attempt has already been accepted.` |
| 400 | `Cannot accept: Call attempt has expired.` + `"attempt_status":"unanswered"` (after 60 s; also sends call_unanswered/call_missed) |
| 400 | `Cannot accept: Call attempt is no longer ringing (Current status: <status>).` |

### 6.3 Reject: `POST rejectScheduledCall` (`api.auth`)
```json
{ "booking_id": 250, "attempt_id": 72, "reason": "busy" }
```
```json
{ "status": 200, "message": "Call attempt rejected successfully. Customer may retry while slot remains eligible.",
  "data": { "attempt_id": 72, "booking_id": 250, "status": "rejected", "reason": "busy", "session_status": "ready" } }
```
Customer gets **Type 37 `call_declined`** and may call again within the slot (max 5 attempts).

### 6.4 Join: `POST joinScheduledSession`
Aliases: `joinAppointmentSession`, `joinConsultationSession`, `joinVideoSession`, `joinCallSession`.
```json
{ "booking_id": 249, "participant": "astrologer" }
```
```json
{ "status": 200, "message": "Waiting for peer to join media channel.",
  "data": { "booking_id": 249, "participant": "astrologer", "is_connected": false, "session_status": "ringing",
            "session_start_time": null, "customer_joined": false, "astrologer_joined": true } }
```
When both have joined: `"message": "Session is fully connected and ongoing."`, `is_connected: true`,
`session_status: "in_progress"`, `session_start_time` set, and both get **Type 38 `session_connected`** (once).
Repeat calls are safe. Errors: 401 `Authentication is required.`, 403 `Unauthorized: Invalid astrologer participant credentials.`

### 6.5 End: `POST endScheduledSession`
Aliases: `completeAppointmentSession`, `completeConsultationSession`.
```json
{ "booking_id": 249, "reason": "astrologer_ended", "notes": null }
```
```json
{ "status": 200, "message": "Appointment session completed and settled successfully.",
  "data": { "id": 249, "status": "completed", "session_status": "completed", "settlement_status": "settled",
            "commission_percentage": "30.00", "commission_amount": "300.00", "astrologer_earning": "700.00",
            "actual_duration": 1, "booking_status": "completed", "...": "booking object" } }
```
Both get **Type 38 `session_ended`** + **Type 39 `consultation_completed`**. Earnings are credited once (repeat
calls return `Appointment session already completed.`). Duration is capped at the slot.
Ended before connection → `Call attempt ended before connection. Booking remains active.` (`session_status`
back to `ready`). Errors: 400 `Cannot end a cancelled appointment.`, 401, 403 `Unauthorized: You do not have permission to end this session.`

### 6.6 Active/ringing call details and recovery after restart
`POST getScheduledCallDetails` (also `GET`; `api.auth`) `{ "booking_id": 249 }`
```json
{ "status": 200, "message": "Call details retrieved.",
  "data": { "booking_id": 249, "session_status": "in_progress", "channel_name": "consultation_249_att1_7400e45c",
            "call_initiated_at": "2026-11-18 11:49:28", "call_accepted_at": "2026-11-18 11:49:28",
            "customer_joined_at": "2026-11-18 11:49:28", "astrologer_joined_at": "2026-11-18 11:49:28",
            "session_start_time": "2026-11-18 11:49:28", "is_connected": true, "availability_state": "ongoing",
            "active_attempt": { "attempt_id": 71, "attempt_number": 1, "status": "connected", "call_type": "video",
                                "call_type_numeric": 11, "is_video": true, "is_audio": false, "initiated_at": "...", "accepted_at": "...", "connected_at": "...",
                                "agora": { "appId": "<agora_app_id>", "channelName": "consultation_249_att1_7400e45c", "token": "<agora_rtc_token>", "uid": 500111, "role": "astrologer" } },
            "agora": { "appId": "<agora_app_id>", "channelName": "consultation_249_att1_7400e45c", "token": "<agora_rtc_token>", "uid": 500111, "role": "astrologer" },
            "call_attempts": [ "..." ] } }
```
Recovery on app start:
1. `getIncomingScheduledCalls {}`: if `total > 0`, show the incoming screen for `data` (countdown `expires_in_seconds`).
2. `getPractitionerAppointments {astrologer_id, filter: "upcoming"}`: for an item with `booking_status` `in_progress`
   (or `ringing` after accepting), call `getScheduledCallDetails` / `getAppointmentDetails` → re-join Agora with
   the returned `agora` (fresh token, uid 500111) → `joinScheduledSession {participant: "astrologer"}`.
3. If the slot has ended, do not re-join. The server completes the session (section 7).

### 6.7 Unanswered calls
If the Astrologer does nothing for 60 s, the attempt becomes `unanswered`, the booking returns to `ready`, the
Customer gets **37 `call_unanswered`** and the Astrologer **37 `call_missed`** (each once per attempt). This is
triggered by whichever comes first: the cron job (every minute), the Astrologer's `getIncomingScheduledCalls`
poll, `getScheduledCallDetails`, or a late `acceptScheduledCall`. Only calls from the last 30 minutes trigger
pushes. The app should also run its own 60 s countdown and close the screen.

---

## 7. Session lifecycle

```
Customer books ──► 33 consultation_requested (Astrologer) / 34 consultation_booked (Customer)
   │  accept ──► 34 consultation_accepted (Customer)          reject ──► 34 consultation_rejected + refund
   ▼
upcoming ── T-10 ──► 35 consultation_reminder (both)   [cron]
   │       T-0  ──► 35 consultation_starting (both)    [cron]
   ▼ window opens (start − 5 min)
ready ── Customer initiateScheduledSession ──► 36 incoming_call (Astrologer), session_status ringing
   │   ├─ Astrologer acceptScheduledCall ──► 37 call_accepted (Customer)
   │   ├─ Astrologer rejectScheduledCall ──► 37 call_declined (Customer) → ready (retry ≤ 5 attempts)
   │   ├─ 60 s no answer ──► 37 call_unanswered (Customer) + 37 call_missed (Astrologer) → ready
   │   └─ Customer hangs up ──► ready (⚠️ no push today)
   ▼ both joinScheduledSession
in_progress ──► 38 session_connected (both)
   │   ├─ either endScheduledSession ──► 38 session_ended + 39 consultation_completed (both), earning settled once
   │   └─ slot end (+60 s) [cron, works with both apps closed; Agora token also expires] ──► same as above, endReason "slot_end"
   ▼
never connected by start + 15 min [cron; the practitioner list also marks it] ──► missed ──► 39 consultation_missed (both)
```

---

## 8. Cron dependencies

| Job | Does | Needed for |
|---|---|---|
| `consultation:send-reminders` (every minute) | T-10 / T-0 reminders, once per slot | Type 35 |
| `consultation:process-sessions` (every minute) | 60 s ringing timeout; auto-complete at slot end + 60 s; missed marking | 37 (when no app polls), 38/39 at slot end, 39 missed |

⚠️ **Not installed as of 2026-11-18** (no entry in `/etc/cron.d`; must be added as site user `astroremedys`
in CloudPanel; see `storage/app/handoff/consultation-cron.md`). Until then reminders are never sent, sessions
whose apps are closed are not completed automatically, and missed bookings get no push.

---

## 9. Verified behaviour (automated, fake FCM, rolled back)

| Check | Result |
|---|---|
| Accept/reject/incoming/accept-call/reject-call: no token → 401, other Astrologer → 403 | ✅ |
| Repeat accept / accept after reject / reject after accept | ✅ 400 with message |
| Reject refunds the Customer's wallet; cancel by Astrologer refunds | ✅ |
| Incoming call → accept → join both → connected → end → settled once; repeat end safe | ✅ |
| Astrologer Agora UID 500111, token expiry slot end + 60 s, fresh token on details | ✅ |
| Late accept after 60 s → 400 + `call_missed` to Astrologer, `call_unanswered` to Customer | ✅ |
| Slot end with no app calls → completed + settled by `consultation:process-sessions` | ✅ |
| Missed + T-10/T-0 reminders sent once per slot | ✅ |
| Data-only incoming call format (switch on) | ✅ |

---

## 10. Known limitations (current code)

1. `getPractitionerAppointments` needs `astrologer_id` in the body (the JWT alone gives 400) and has no `rejected` filter.
2. Ownership is not enforced for lists, details, reschedule or cancel (log-only).
3. Customer hang-up while ringing sends nothing to the Astrologer.
4. Reschedule: always resets acceptance, accepts past dates, leaves missed bookings missed (with the old attempt
   count, so they cannot be called), records "user" even when the Astrologer rescheduled, and is not locked against
   concurrent bookings.
5. Customer-facing responses expose Astrologer identity and bank fields. Astrologer-facing responses
   (accept, end, legacy list) expose the Customer's phone, address and pincode.
6. Cron jobs not installed; the Agora webhook secret is not configured.
7. `session_message` texts are written for the Customer.

## 11. Proposed backend fixes (awaiting approval; nothing applied)

| # | Fix | Files | Risk / note |
|---|---|---|---|
| F1 | New Type 37 event **`call_cancelled`** to the Astrologer when the Customer ends a ringing call (`endScheduledSession` before connection); de-duplicated per attempt | ConsultationNotifier, ConsultationBookingController | additive; the Astrologer app must dismiss the call screen on it |
| F2 | `getPractitionerAppointments`: use the JWT Astrologer when `astrologer_id` is absent; add `filter: "rejected"` (`practitioner_acceptance = rejected`). `cancelled` unchanged. | ConsultationBookingController | additive |
| F3 | Ownership: always enforce on **writes** (reschedule/cancel by a non-party → 403), independent of the switch; turn on `CONSULT_REQUIRE_AUTH=true` for reads once both apps send JWTs | ConsultationBookingController, `.env` (approval) | old app builds that omit the token would get 401 on reads after the switch |
| F4 | Response sanitizing: hide Astrologer identity/bank/contact fields and commission/earning in all Customer responses; hide the Customer's phone/email/address/pincode from Astrologer responses (birth details kept for consultations, to be confirmed) | ConsultationBookingController, AstrologerController (legacy list) | apps must not depend on those fields |
| F5 | Accept catalogue IDs in `getAstrologersByConsultationService.consultation_service_id` (treat as `astrologer_type_id` when not a legacy ID) | ConsultationBookingController | today it already works with `astrologer_type_id` |
| F6 | Reschedule: transaction + row lock + slot re-check; reject past slots; reset `session_status` → `pending`, clear call fields and `call_attempts_count` (so missed/expired bookings become callable); record the real actor; keep acceptance when the **Astrologer** reschedules, reset to pending when the **Customer** does (product decision) | ConsultationBookingController | changes current reschedule semantics |
| F7 | Install the two cron entries | CloudPanel (admin) | none for unrelated jobs |
