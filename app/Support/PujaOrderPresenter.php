<?php

namespace App\Support;

use App\Models\PujaOrder;
use Illuminate\Support\Facades\DB;

/**
 * Customer-facing view of a Puja order: normalized status, the Astrologer's display name and
 * safe relation fields. Never exposes Aadhaar, PAN, bank, UPI or document data.
 */
class PujaOrderPresenter
{
    /** Public Astrologer fields a Customer may see. */
    public const ASTROLOGER_PUBLIC_FIELDS = ['id', 'name', 'displayName', 'profileImage', 'slug'];

    /** Customer fields an assigned Astrologer may see (the order itself carries the puja address). */
    public const CUSTOMER_FIELDS_FOR_ASTROLOGER = ['id', 'name', 'profile', 'gotra'];

    /** pending | accepted | rejected | in_progress | completed | cancelled */
    public static function bookingStatus(PujaOrder $order): string
    {
        $status = (string) $order->getRawOriginal('status');
        $orderStatus = (string) $order->getRawOriginal('puja_order_status');
        $acceptance = (string) $order->getRawOriginal('pandit_acceptance');

        if ($status === 'cancelled' || $orderStatus === 'cancelled') {
            return 'cancelled';
        }
        if ($status === 'completed' || $orderStatus === 'completed') {
            return 'completed';
        }
        if ($status === 'in_progress') {
            return 'in_progress';
        }
        if ($acceptance === 'accepted' || $status === 'confirmed') {
            return 'accepted';
        }
        if ($acceptance === 'rejected' && empty($order->getRawOriginal('astrologer_id'))) {
            return 'rejected';
        }
        return 'pending';
    }

    public static function displayName($astrologer): ?string
    {
        if (!$astrologer) {
            return null;
        }
        $name = trim((string) ($astrologer->displayName ?? '')) ?: trim((string) ($astrologer->name ?? ''));
        return $name !== '' ? $name : null;
    }

    /** Astrologer shown to the Customer: the assigned one, or for a rejected booking the one who rejected it. */
    public static function astrologerFor(PujaOrder $order): ?object
    {
        $assignedId = $order->getRawOriginal('astrologer_id');
        if (!empty($assignedId)) {
            return DB::table('astrologers')->where('id', $assignedId)->first(['id', 'name', 'displayName']);
        }
        if (self::bookingStatus($order) === 'rejected') {
            $rejectedBy = DB::table('puja_order_histories')
                ->where('puja_order_id', $order->id)
                ->where('action', 'rejected')
                ->where('performed_by_type', 'astrologer')
                ->orderByDesc('id')
                ->value('performed_by_id');
            if ($rejectedBy) {
                return DB::table('astrologers')->where('id', $rejectedBy)->first(['id', 'name', 'displayName']);
            }
        }
        return null;
    }

    /**
     * Adds order_id / booking_status / astrologer_id / astrologer_name and restricts relations.
     * $viewerIsCustomer: true when the caller owns the order; false for the assigned Astrologer.
     */
    public static function present(PujaOrder $order, bool $viewerIsCustomer): PujaOrder
    {
        $astro = self::astrologerFor($order);

        $order->order_id = (int) $order->id;
        $order->booking_status = self::bookingStatus($order);
        $order->astrologer_id = $astro ? (int) $astro->id : null;
        $order->astrologer_name = self::displayName($astro);

        if ($order->relationLoaded('astrologer') && $order->astrologer) {
            $order->astrologer->setVisible(self::ASTROLOGER_PUBLIC_FIELDS);
        }
        if (!$viewerIsCustomer && $order->relationLoaded('user') && $order->user) {
            $order->user->setVisible(self::CUSTOMER_FIELDS_FOR_ASTROLOGER);
        }
        return $order;
    }
}
