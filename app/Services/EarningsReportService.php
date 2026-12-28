<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Everything the platform earned, for the admin earning pages. It only reads; all amounts are stored in rupees.
 *
 * Chat, call, report, gift, puja and course income is in admin_get_commissions. Consultation and Reiki keep
 * their split in the booking, and AI services and PDFs have no astrologer, so the whole amount is the admin's.
 */
class EarningsReportService
{
    public const TYPES = [
        'chat' => 'Chat',
        'call' => 'Call',
        'consultation' => 'Consultation',
        'reiki' => 'Reiki',
        'puja' => 'Puja',
        'report' => 'Report',
        'gift' => 'Gift',
        'course' => 'Course',
        'aiChat' => 'AI Chat',
        'palmReading' => 'AI Palm Reading',
        'faceReading' => 'AI Face Reading',
        'kundliPdf' => 'Kundli PDF',
        'matchingPdf' => 'Kundli Matching PDF',
        'remediesPdf' => 'Remedies PDF',
    ];

    /** Start of wallettransaction.transactionType for services sold without an astrologer */
    private const WALLET_SALES = [
        'palmReading' => 'AI Palm Reading Order',
        'faceReading' => 'AI Face Reading Order',
        'kundliPdf' => 'Kundali PDF',
        'matchingPdf' => 'Kundli Matching PDF',
        'remediesPdf' => 'Remedies PDF',
    ];

    /** One row per sale: orderType, user_id, astrologer_id, totalMin, total, astrologer_earning, admin_earning, earned_at */
    public static function rows(): Builder
    {
        $columns = fn ($type, $user, $astrologer, $minutes, $total, $astrologerEarning, $adminEarning, $date, $id) => "$type as orderType, "
            . "CAST($user AS UNSIGNED) as user_id, CAST($astrologer AS UNSIGNED) as astrologer_id, CAST($minutes AS DECIMAL(10,0)) as totalMin, "
            . "CAST($total AS DECIMAL(12,2)) as total, CAST($astrologerEarning AS DECIMAL(12,2)) as astrologer_earning, "
            . "CAST($adminEarning AS DECIMAL(12,2)) as admin_earning, $date as earned_at, $id as source_id";

        // Without an astrologer nobody else gets a share. A puja is shared without its GST.
        $astrologerShare = "CASE WHEN o.astrologerId IS NULL THEN 0 WHEN o.orderType = 'puja' THEN o.payableAmount - c.amount ELSE o.totalPayable - c.amount END";
        $rows = DB::table('admin_get_commissions as c')
            ->join('order_request as o', 'o.id', '=', 'c.orderId')
            ->selectRaw($columns('o.orderType', 'o.userId', 'o.astrologerId', 'o.totalMin', 'o.totalPayable', $astrologerShare, 'c.amount', 'o.created_at', 'o.id'));

        $rows->unionAll(DB::table('consultation_bookings as b')
            ->where('b.settlement_status', 'settled')
            ->selectRaw($columns("CASE WHEN b.is_reiki = 1 THEN 'reiki' ELSE 'consultation' END", 'b.user_id', 'b.astrologer_id', 'b.actual_duration',
                'b.total_amount', 'b.astrologer_earning', 'b.commission_amount', 'COALESCE(b.session_end_time, b.updated_at)', 'b.id')));

        $rows->unionAll(DB::table('order_request as o')
            ->where('o.orderType', 'aiChat')->whereRaw('CAST(o.totalPayable AS DECIMAL(12,2)) > 0')
            ->selectRaw($columns('o.orderType', 'o.userId', 'NULL', 'o.totalMin', 'o.totalPayable', '0', 'o.totalPayable', 'o.created_at', 'o.id')));

        foreach (self::WALLET_SALES as $type => $label) {
            $sales = DB::table('wallettransaction as w')
                ->where('w.isCredit', 0)->where('w.transactionType', 'like', $label . '%')->where('w.amount', '>', 0);
            if ($type === 'palmReading' || $type === 'faceReading') {
                // The money of a failed reading went back to the customer
                $sales->whereNotIn('w.id', DB::table('ai_reading_orders')->whereIn('status', ['failed', 'refunded'])
                    ->whereNotNull('wallet_transaction_id')->select('wallet_transaction_id'));
            }
            $rows->unionAll($sales->selectRaw($columns("'$type'", 'w.userId', 'NULL', 'NULL', 'w.amount', '0', 'w.amount', 'w.created_at', 'w.id')));
        }

        return DB::query()->fromSub($rows, 'e');
    }

    /** What the admin earned in total: the same rows as on the Admin Earnings page */
    public static function adminTotal(): float
    {
        return (float) self::rows()->sum('e.admin_earning');
    }

    /** What the admin earned per month, as ['2026-12' => 1234.5] */
    public static function adminByMonth(string $from): array
    {
        return self::rows()->where('e.earned_at', '>=', $from . '-01 00:00:00')
            ->selectRaw('SUBSTR(e.earned_at, 1, 7) as ym, SUM(e.admin_earning) as earned')
            ->groupByRaw('SUBSTR(e.earned_at, 1, 7)')
            ->pluck('earned', 'ym')->map(fn ($v) => (float) $v)->all();
    }

    /** Rows of the Admin Earnings page with names, filtered as on that page, newest first */
    public static function adminRows(Request $request): Builder
    {
        $query = self::rows()
            ->leftJoin('users', 'users.id', '=', 'e.user_id')
            ->leftJoin('astrologers', 'astrologers.id', '=', 'e.astrologer_id')
            ->select('e.*', 'users.name as customerName', 'users.profile as userProfile', 'astrologers.profileImage as astrologerProfile')
            ->selectRaw("CASE WHEN users.id IS NULL THEN 1 ELSE 0 END as customerDeleted")
            ->selectRaw('astrologers.name as astrologerFullName')
            ->selectRaw('CASE WHEN astrologers.id IS NULL OR astrologers.isDelete = 1 OR astrologers.deleted_at IS NOT NULL THEN 1 ELSE 0 END as astrologerDeleted')
            ->orderByDesc('e.earned_at')->orderByDesc('e.source_id');

        if ($search = $request->searchString) {
            $query->where(function ($q) use ($search) {
                foreach (['users.name', 'users.contactNo', 'astrologers.name', 'astrologers.contactNo'] as $column) {
                    $q->orWhere($column, 'like', '%' . $search . '%');
                }
            });
        }
        if ($request->orderType) {
            $query->where('e.orderType', $request->orderType);
        }
        if ($request->from_date) {
            $query->where('e.earned_at', '>=', $request->from_date . ' 00:00:00');
        }
        if ($request->to_date) {
            $query->where('e.earned_at', '<=', $request->to_date . ' 23:59:59');
        }

        return $query;
    }

    /** Adds the texts shown on the page, in the CSV and in the PDF */
    public static function withLabels($rows)
    {
        return $rows->each(function ($row) {
            $row->typeLabel = self::TYPES[$row->orderType] ?? ucfirst((string) $row->orderType);
            $row->userName = $row->customerDeleted ? 'Deleted customer' : ($row->customerName ?: '--');
            $row->astrologerName = !$row->astrologer_id ? '--'
                : ($row->astrologerDeleted ? 'Deleted astrologer' . ($row->astrologerFullName ? ' (' . $row->astrologerFullName . ')' : '') : $row->astrologerFullName);
            $row->minutes = $row->totalMin ? (int) $row->totalMin . ' min' : '--';
            $row->date = $row->earned_at ? date('d-m-Y h:i a', strtotime($row->earned_at)) : '--';
        });
    }

    /** What each current astrologer earned, per service */
    public static function perAstrologer(?int $astrologerId = null)
    {
        $sums = self::rows()
            ->join('astrologers', 'astrologers.id', '=', 'e.astrologer_id')
            ->where('astrologers.isDelete', 0)->whereNull('astrologers.deleted_at')
            ->when($astrologerId, fn ($q) => $q->where('e.astrologer_id', $astrologerId))
            ->groupBy('e.astrologer_id', 'e.orderType', 'astrologers.name', 'astrologers.userId')
            ->selectRaw('e.astrologer_id as astrologerId, e.orderType, astrologers.name as astrologerName, astrologers.userId, SUM(e.astrologer_earning) as earned')
            ->get();

        return $sums->groupBy('astrologerId')->map(function ($types) {
            $earned = $types->pluck('earned', 'orderType')->map(fn ($v) => (float) $v);

            return (object) [
                'astrologerId' => $types[0]->astrologerId,
                'astrologerName' => $types[0]->astrologerName,
                'userId' => $types[0]->userId,
                'totalEarning' => $earned->sum(),
                'earned' => $earned,
            ];
        })->sortByDesc('totalEarning')->values();
    }

    /** Orders and completed bookings of one astrologer, for the "View" page and its CSV and PDF */
    public static function astrologerOrders($astrologerId): Builder
    {
        $orders = DB::table('order_request')->where('astrologerId', $astrologerId)->where('orderType', '!=', 'astromall')
            ->selectRaw('id, CAST(userId AS UNSIGNED) as user_id, orderType, CAST(totalPayable AS DECIMAL(12,2)) as totalPayable, CAST(totalMin AS DECIMAL(10,0)) as totalMin, created_at')
            ->unionAll(DB::table('consultation_bookings')->where('astrologer_id', $astrologerId)->where('settlement_status', 'settled')
                ->selectRaw("id, user_id, CASE WHEN is_reiki = 1 THEN 'reiki' ELSE 'consultation' END, CAST(total_amount AS DECIMAL(12,2)), CAST(actual_duration AS DECIMAL(10,0)), COALESCE(session_end_time, updated_at)"));

        return DB::query()->fromSub($orders, 'o')
            ->leftJoin('users', 'users.id', '=', 'o.user_id')
            ->select('o.*')->selectRaw("CASE WHEN users.id IS NULL THEN 'Deleted customer' ELSE users.name END as userName")
            ->orderByDesc('o.created_at')->orderByDesc('o.id');
    }
}
