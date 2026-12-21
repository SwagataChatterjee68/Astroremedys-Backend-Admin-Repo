<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Customer -> astrologer reviews linked to one completed service transaction (table user_reviews).
 *
 * One review per (service_type, service_transaction_id), enforced by the unique index
 * user_reviews_service_txn_unique. Eligibility is decided here from the transaction row itself, following the
 * existing lifecycles (nothing in the chat / call / booking / puja flows is changed):
 *
 *  service       table                   customer  astrologer     eligible when
 *  chat          chatrequest             userId    astrologerId   chatStatus = Completed AND totalMin >= 1
 *  audio_call    callrequest (type 10)   userId    astrologerId   callStatus = Completed AND totalMin >= 1
 *  video_call    callrequest (type 11)   userId    astrologerId   callStatus = Completed AND totalMin >= 1
 *  consultation  consultation_bookings   user_id   astrologer_id  is_reiki = 0, status = completed, session_status = completed,
 *                                                                 not cancelled, not refunded, paid (or free)
 *  reiki         consultation_bookings   user_id   astrologer_id  same with is_reiki = 1
 *  puja          puja_orders             user_id   astrologer_id  status = completed, is_puja_approved = approved,
 *                                                                 not cancelled, not refunded, paid
 *
 * Completed + totalMin = 0 (call/chat ended within 30 s, rounded to 0 billed minutes) is not reviewable.
 */
class ReviewService
{
    public const TYPES = ['chat', 'audio_call', 'video_call', 'consultation', 'reiki', 'puja'];

    public const MAX_REVIEW_LENGTH = 255; // user_reviews.review is varchar(255)
    public const MAX_REPLY_LENGTH = 100;  // user_reviews.reply is varchar(100)

    private const PAID = ['paid', 'success', 'successful', 'captured', 'completed'];
    private const NO_REFUND = ['', 'not_applicable', 'not applicable', 'none', 'n/a', '0'];

    /** Base query for the transaction behind a review type. */
    public static function transactionQuery(string $type)
    {
        switch ($type) {
            case 'chat':
                return DB::table('chatrequest');
            case 'audio_call':
            case 'video_call':
                return DB::table('callrequest');
            case 'consultation':
            case 'reiki':
                return DB::table('consultation_bookings');
            case 'puja':
                return DB::table('puja_orders');
        }
        throw new \InvalidArgumentException('Unsupported service type');
    }

    public static function findTransaction(string $type, $id, bool $lock = false)
    {
        $q = self::transactionQuery($type)->where('id', $id);
        if ($lock) {
            $q->lockForUpdate();
        }
        return $q->first();
    }

    /** Customer and astrologer ids of a transaction row. */
    public static function parties(string $type, $row): array
    {
        if (in_array($type, ['chat', 'audio_call', 'video_call'], true)) {
            return [(int) ($row->userId ?? 0), (int) ($row->astrologerId ?? 0)];
        }
        return [(int) ($row->user_id ?? 0), (int) ($row->astrologer_id ?? 0)];
    }

    /**
     * Is this transaction row a successfully completed service of $type?
     * @return array{0: bool, 1: ?string} [eligible, reason when not]
     */
    public static function evaluate(string $type, $row): array
    {
        $l = fn($v) => strtolower(trim((string) $v));

        switch ($type) {
            case 'chat':
                if ($l($row->chatStatus ?? '') !== 'completed') return [false, 'not_completed'];
                if ((float) ($row->totalMin ?? 0) < 1) return [false, 'no_billed_minutes'];
                return [true, null];

            case 'audio_call':
            case 'video_call':
                $expected = $type === 'audio_call' ? 10 : 11;
                if ((int) ($row->call_type ?? 0) !== $expected) return [false, 'wrong_service_type'];
                if ($l($row->callStatus ?? '') !== 'completed') return [false, 'not_completed'];
                if ((float) ($row->totalMin ?? 0) < 1) return [false, 'no_billed_minutes'];
                return [true, null];

            case 'consultation':
            case 'reiki':
                if ((int) ($row->is_reiki ?? 0) !== ($type === 'reiki' ? 1 : 0)) return [false, 'wrong_service_type'];
                if (!empty($row->cancelled_at) || $l($row->status ?? '') === 'cancelled' || $l($row->session_status ?? '') === 'cancelled') return [false, 'cancelled'];
                if (!in_array($l($row->refund_status ?? ''), self::NO_REFUND, true)) return [false, 'refunded'];
                if ($l($row->status ?? '') !== 'completed' || $l($row->session_status ?? '') !== 'completed') return [false, 'not_completed'];
                if (!in_array($l($row->payment_status ?? ''), self::PAID, true) && (float) ($row->total_amount ?? 0) > 0) return [false, 'not_paid'];
                return [true, null];

            case 'puja':
                if (!empty($row->cancelled_at) || $l($row->status ?? '') === 'cancelled') return [false, 'cancelled'];
                if (!in_array($l($row->refund_status ?? ''), self::NO_REFUND, true) || !in_array($l($row->puja_refund_status ?? ''), self::NO_REFUND, true)) return [false, 'refunded'];
                if ($l($row->status ?? '') !== 'completed') return [false, 'not_completed'];
                if ($l($row->is_puja_approved ?? '') !== 'approved') return [false, 'not_approved'];
                if (!in_array($l($row->payment_status ?? ''), self::PAID, true)) return [false, 'not_paid'];
                if (empty($row->astrologer_id)) return [false, 'no_astrologer'];
                return [true, null];
        }
        return [false, 'unsupported_service_type'];
    }

    /**
     * Most recent eligible, not-yet-reviewed transaction of $customerId with $astrologerId, over all six services.
     * Used for reviews from older app versions that do not send service_type / service_transaction_id.
     * @return array{0: string, 1: int}|null [service_type, transaction id]
     */
    public static function latestReviewableTransaction(int $customerId, int $astrologerId): ?array
    {
        $candidates = [];
        foreach (DB::table('chatrequest')->where('userId', $customerId)->where('astrologerId', $astrologerId)->where('chatStatus', 'Completed')->orderByDesc('id')->limit(50)->get() as $r) {
            $candidates[] = ['chat', $r, $r->updated_at ?? $r->created_at];
        }
        foreach (DB::table('callrequest')->where('userId', $customerId)->where('astrologerId', $astrologerId)->where('callStatus', 'Completed')->orderByDesc('id')->limit(50)->get() as $r) {
            if ($t = self::callType($r)) $candidates[] = [$t, $r, $r->updated_at ?? $r->created_at];
        }
        foreach (DB::table('consultation_bookings')->where('user_id', $customerId)->where('astrologer_id', $astrologerId)->where('status', 'completed')->orderByDesc('id')->limit(50)->get() as $r) {
            $candidates[] = [(int) $r->is_reiki === 1 ? 'reiki' : 'consultation', $r, $r->session_end_time ?? $r->updated_at];
        }
        foreach (DB::table('puja_orders')->where('user_id', $customerId)->where('astrologer_id', $astrologerId)->where('status', 'completed')->orderByDesc('id')->limit(50)->get() as $r) {
            $candidates[] = ['puja', $r, $r->actual_end_time ?? $r->updated_at];
        }
        // Deterministic: newest end/update time first; ties -> higher transaction id; then a fixed service order.
        $order = array_flip(self::TYPES);
        usort($candidates, function ($a, $b) use ($order) {
            return strcmp((string) $b[2], (string) $a[2])
                ?: ((int) $b[1]->id <=> (int) $a[1]->id)
                ?: ($order[$a[0]] <=> $order[$b[0]]);
        });
        $reviewed = [];
        foreach ($candidates as [$type, $row]) {
            $reviewed[$type] ??= [];
        }
        foreach (array_keys($reviewed) as $type) {
            $ids = array_map(fn($c) => (int) $c[1]->id, array_filter($candidates, fn($c) => $c[0] === $type));
            $reviewed[$type] = self::reviewIds($type, $ids);
        }
        foreach ($candidates as [$type, $row]) {
            if (isset($reviewed[$type][(int) $row->id])) continue;
            [$eligible] = self::evaluate($type, $row);
            if ($eligible) return [$type, (int) $row->id];
        }
        return null;
    }

    /** Public review lists: drop fields that identify another customer's transaction. Returns the same collection. */
    public static function forPublicList($reviews)
    {
        foreach ($reviews as $r) {
            if (is_object($r)) {
                unset($r->service_transaction_id);
            }
        }
        return $reviews;
    }

    /** Human message for a reason code (shown by the app). */
    public static function reasonMessage(?string $reason): string
    {
        return [
            'not_completed' => 'You can review this service only after it has been completed.',
            'no_billed_minutes' => 'This session was too short to be reviewed.',
            'cancelled' => 'Cancelled services cannot be reviewed.',
            'refunded' => 'Refunded services cannot be reviewed.',
            'not_paid' => 'This service has not been paid and cannot be reviewed.',
            'not_approved' => 'This puja can be reviewed after its completion has been approved.',
            'no_astrologer' => 'No astrologer was assigned to this puja.',
            'wrong_service_type' => 'This transaction does not belong to the selected service type.',
        ][$reason] ?? 'This service cannot be reviewed.';
    }

    /**
     * Rating policy: 1 to 5 in steps of 0.5 (existing data already contains a 2.5 rating).
     * Returns the value as stored in the varchar column ("5", "4.5"), or null when invalid.
     */
    public static function normalizeRating($value): ?string
    {
        if (!is_numeric($value)) return null;
        $v = (float) $value;
        if ($v < 1 || $v > 5 || fmod($v * 2, 1.0) != 0.0) return null;
        return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }

    /** Visible astrologer reviews: not soft-deleted, not deactivated by moderation. Legacy NULLs count as visible. */
    public static function scopeVisible($query, string $alias = 'user_reviews')
    {
        return $query
            ->where(fn($q) => $q->whereNull("$alias.isActive")->orWhere("$alias.isActive", 1))
            ->where(fn($q) => $q->whereNull("$alias.isDelete")->orWhere("$alias.isDelete", 0));
    }

    /**
     * Average, count and star histogram of an astrologer's visible reviews (customer + admin-added; never product
     * reviews, which have no astrologerId). No reviews -> average 0.0, count 0.
     */
    public static function ratingSummary($astrologerId): array
    {
        $ratings = self::scopeVisible(DB::table('user_reviews'))
            ->where('user_reviews.astrologerId', $astrologerId)
            ->pluck('rating');
        $hist = ['oneStarRating' => 0, 'twoStarRating' => 0, 'threeStarRating' => 0, 'fourStarRating' => 0, 'fiveStarRating' => 0];
        $keys = [1 => 'oneStarRating', 2 => 'twoStarRating', 3 => 'threeStarRating', 4 => 'fourStarRating', 5 => 'fiveStarRating'];
        $sum = 0.0;
        $n = 0;
        foreach ($ratings as $r) {
            if (!is_numeric($r)) continue;
            $sum += (float) $r;
            $n++;
            $round = (int) round((float) $r);
            if (isset($keys[$round])) $hist[$keys[$round]]++;
        }
        return ['average' => $n ? round($sum / $n, 1) : 0.0, 'count' => $n, 'histogram' => $hist];
    }

    /** Averages and counts for many astrologers in one query: [astrologerId => ['average' => float, 'count' => int]]. */
    public static function ratingSummaries(array $astrologerIds): array
    {
        if (!$astrologerIds) return [];
        $rows = self::scopeVisible(DB::table('user_reviews'))
            ->whereIn('user_reviews.astrologerId', $astrologerIds)
            ->groupBy('user_reviews.astrologerId')
            ->select('user_reviews.astrologerId', DB::raw('AVG(user_reviews.rating) as avg_rating'), DB::raw('COUNT(*) as cnt'))
            ->get();
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->astrologerId] = ['average' => round((float) $r->avg_rating, 1), 'count' => (int) $r->cnt];
        }
        return $out;
    }

    /** [transactionId => reviewId] for transactions of one type. */
    public static function reviewIds(string $type, array $transactionIds): array
    {
        $transactionIds = array_values(array_unique(array_filter(array_map('intval', $transactionIds))));
        if (!$transactionIds) return [];
        return DB::table('user_reviews')
            ->where('service_type', $type)
            ->whereIn('service_transaction_id', $transactionIds)
            ->pluck('id', 'service_transaction_id')
            ->mapWithKeys(fn($reviewId, $txnId) => [(int) $txnId => (int) $reviewId])
            ->all();
    }

    /** Review service type of a callrequest row. */
    public static function callType($row): ?string
    {
        $t = (int) ($row->call_type ?? 0);
        return $t === 10 ? 'audio_call' : ($t === 11 ? 'video_call' : null);
    }

    /**
     * Adds review fields to transaction items (objects or arrays) for history / detail responses:
     *   review_service_type, review_transaction_id, can_review, is_reviewed, review_id
     * $typeOf: string type, or callable(item) => ?string. $idOf: callable(item) => transaction id.
     * $viewerUserId: the authenticated user; can_review is true only for that user's own eligible, unreviewed items.
     * $rowOf: optional callable(item) => object with the RAW database columns (for Eloquent models whose accessors
     * change status values, e.g. ConsultationBooking / PujaOrder). Default: the item itself.
     * Only the five review_* / can_review / is_reviewed fields are added; existing fields are never changed.
     */
    public static function annotate(iterable $items, $typeOf, callable $idOf, $viewerUserId, ?callable $rowOf = null): void
    {
        $list = [];
        foreach ($items as $k => $item) {
            $list[$k] = $item;
        }
        $byType = [];
        foreach ($list as $item) {
            $t = is_callable($typeOf) ? $typeOf($item) : $typeOf;
            if ($t) $byType[$t][] = $idOf($item);
        }
        $reviewed = [];
        foreach ($byType as $t => $ids) {
            $reviewed[$t] = self::reviewIds($t, $ids);
        }
        foreach ($list as $item) {
            $t = is_callable($typeOf) ? $typeOf($item) : $typeOf;
            $id = (int) $idOf($item);
            $row = $rowOf ? $rowOf($item) : (is_array($item) ? (object) $item : $item);
            $reviewId = $t ? ($reviewed[$t][$id] ?? null) : null;
            $canReview = false;
            if ($t && !$reviewId) {
                [$customerId] = self::parties($t, $row);
                [$eligible] = self::evaluate($t, $row);
                $canReview = $eligible && $viewerUserId && $customerId === (int) $viewerUserId;
            }
            if (!is_object($item)) {
                continue; // arrays: use annotateArray()
            }
            $item->review_service_type = $t;
            $item->review_transaction_id = $id ?: null;
            $item->can_review = $canReview;
            $item->is_reviewed = (bool) $reviewId;
            $item->review_id = $reviewId;
        }
    }

    /** Same as annotate() for a single array item; returns the item with the fields merged in. */
    public static function annotateArray(array $item, ?string $type, $transactionId, $viewerUserId, ?object $row = null): array
    {
        $reviewId = $type ? (self::reviewIds($type, [$transactionId])[(int) $transactionId] ?? null) : null;
        $canReview = false;
        if ($type && !$reviewId && $row) {
            [$customerId] = self::parties($type, $row);
            [$eligible] = self::evaluate($type, $row);
            $canReview = $eligible && $viewerUserId && $customerId === (int) $viewerUserId;
        }
        return $item + [
            'review_service_type' => $type,
            'review_transaction_id' => $transactionId ? (int) $transactionId : null,
            'can_review' => $canReview,
            'is_reviewed' => (bool) $reviewId,
            'review_id' => $reviewId,
        ];
    }
}
