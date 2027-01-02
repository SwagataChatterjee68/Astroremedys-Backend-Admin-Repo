<?php

namespace App\Services;

use App\Models\ReportPurchase;
use App\Models\UserModel\UserReport;
use Illuminate\Support\Facades\DB;

/** Turns a paid report into an order. Prices always come from the catalog, never from the browser. */
class ReportOrderService
{
    public function __construct(private ReportCatalog $catalog)
    {
    }

    public function alreadyBought(array $report, int $userId): bool
    {
        return !$report['personal'] && ReportPurchase::where('user_id', $userId)
            ->where('report_product_id', $report['id'])->where('payment_status', 'success')->exists();
    }

    /**
     * What this customer already has, by report key. 'requested': ordered, the PDF is not uploaded yet.
     * 'ready': the PDF can be downloaded; the url is the file, or the order page when there are several files.
     *
     * @return array<string, array{state: string, url: ?string}>
     */
    public function mine(int $userId): array
    {
        $mine = [];
        foreach (self::planRequests($userId) as $id => $request) {
            $mine['plan-' . $id] = ['state' => $request['file'] ? 'ready' : 'requested', 'url' => $request['file'] ? asset($request['file']) : null];
        }
        foreach (ReportPurchase::with('reportProduct')->where('user_id', $userId)->where('payment_status', 'success')->orderBy('id')->get() as $purchase) {
            $files = $purchase->reportProduct->pdf_file_path ?? [];
            $mine['pdf-' . $purchase->report_product_id] = [
                'state' => 'ready',
                'url' => count($files) === 1 ? asset(reset($files)) : route('front.reportOrder', 'P' . $purchase->id),
            ];
        }

        return $mine;
    }

    /**
     * Kundli and matchmaking plans this customer ordered: plan id => newest PDF, or null until every ordered PDF is uploaded.
     *
     * @return array<int, array{file: ?string}>
     */
    public static function planRequests(int $userId): array
    {
        // With an astrologer, reportType is a report_types id, not a plan id.
        return UserReport::where('userId', $userId)
            ->where(fn ($q) => $q->whereNull('astrologerId')->orWhere('astrologerId', 0))
            ->orderByDesc('id')->toBase()->get(['reportType', 'reportFile'])
            ->groupBy('reportType')
            ->map(fn ($rows) => ['file' => $rows->contains(fn ($r) => empty($r->reportFile)) ? null : $rows->first()->reportFile])
            ->all();
    }

    /** @return string|null the order reference, or null when the wallet balance is too low */
    public function payFromWallet(array $report, int $userId, array $details): ?string
    {
        return DB::transaction(function () use ($report, $userId, $details) {
            $title = $this->paymentTitle($report);
            if ($report['price'] > 0) {
                $debit = WalletBalanceService::debitCashbackFirst($userId, $report['price'], $report['personal'] ? 'kundli_report' : 'remedies_pdf', $report['id'], $title);
                if (empty($debit['ok'])) {
                    return null;
                }
                DB::table('wallettransaction')->insert([
                    'userId' => $userId,
                    'amount' => $report['price'],
                    'isCredit' => false,
                    'orderId' => $report['id'],
                    'transactionType' => $title,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $this->create($report, $userId, $details);
        });
    }

    /**
     * Order for a finished online payment. Returns null when the payment is not for a report or is
     * smaller than its price; the money then goes to the wallet like any other recharge.
     */
    public function fromPayment($payment): ?string
    {
        $info = $payment->payment_order_info;
        $info = is_array($info) ? $info : (json_decode((string) $info, true) ?: []);
        $report = isset($info['report_key']) && is_string($info['report_key']) ? $this->catalog->find($info['report_key']) : null;
        if (!$report || (float) $payment->amount + 0.001 < $report['price'] || $this->alreadyBought($report, (int) $payment->userId)) {
            return null;
        }

        return $this->create($report, (int) $payment->userId, (array) ($info['details'] ?? []));
    }

    /** Saved the same way as orders from the app, so the admin, the app and My Reports all show it. */
    private function create(array $report, int $userId, array $details): string
    {
        if (!$report['personal']) {
            return 'P' . ReportPurchase::create([
                'user_id' => $userId,
                'report_product_id' => $report['id'],
                'amount_paid' => $report['price'],
                'payment_status' => 'success',
            ])->id;
        }

        $user = DB::table('users')->where('id', $userId)->first(['contactNo', 'countryCode']);
        $get = fn ($name) => isset($details[$name]) && is_string($details[$name]) && $details[$name] !== '' ? $details[$name] : null;
        $type = $report['type'] === 'matchmaking' ? 'Matchmaking' : 'Kundli';

        $row = new UserReport();
        $row->forceFill([
            'userId' => $userId,
            'firstName' => $get('name'),
            'lastName' => '',
            'contactNo' => ($user->contactNo ?? null) ?: $get('whatsapp'),
            'whatsapp_no' => $get('whatsapp'),
            'email' => $get('email'),
            'gender' => $get('gender'),
            'birthDate' => $get('birthDate'),
            'birthTime' => $get('birthTime'),
            'birthPlace' => $get('birthPlace'),
            'country' => 'India',
            'occupation' => 'N/A',
            'maritalStatus' => 'Single',
            'answerLanguage' => str_contains($report['language'], '(') ? trim(explode('(', $report['language'])[1], ') ') : 'English',
            'partnerName' => $get('partnerName'),
            'partnerBirthDate' => $get('partnerBirthDate'),
            'partnerBirthTime' => $get('partnerBirthTime'),
            'partnerBirthPlace' => $get('partnerBirthPlace'),
            'comments' => mb_substr('Report: ' . $report['title'], 0, 160) . ' (' . mb_substr($report['badge'], 0, 40) . ') | Type: ' . $type
                . ($get('birthTime') ? '' : ' | Birth time not known'),
            'reportType' => $report['id'],
            'reportFile' => \App\Models\ReportPlan::whereKey($report['id'])->value('pdf_file') ?: null,
            'countryCode' => ($user->countryCode ?? null) ?: '+91',
            'reportRate' => $report['price'],
            'createdBy' => $userId,
            'modifiedBy' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ])->save();

        return 'R' . $row->id;
    }

    /** What the confirmation page shows; null when the order is not this customer's. */
    public function order(string $ref, int $userId): ?array
    {
        if (!preg_match('/^([RP])(\d{1,12})$/', $ref, $m)) {
            return null;
        }
        if ($m[1] === 'P') {
            $row = ReportPurchase::with('reportProduct')->where('user_id', $userId)->where('payment_status', 'success')->find((int) $m[2]);

            return $row && $row->reportProduct ? [
                'ref' => $ref, 'personal' => false, 'title' => $row->reportProduct->title, 'files' => $row->reportProduct->pdf_file_path,
            ] : null;
        }
        $row = DB::table('user_reports')->where('id', (int) $m[2])->where('userId', $userId)->where('isDelete', 0)->first();
        if (!$row) {
            return null;
        }
        $title = preg_match('/^Report:\s*(.+?)\s*\([^()]*\)\s*\|/u', (string) $row->comments, $t) ? $t[1] : 'Report';

        return [
            'ref' => $ref, 'personal' => true, 'title' => $title, 'name' => $row->firstName,
            'whatsapp' => $row->whatsapp_no, 'email' => $row->email, 'files' => [],
        ];
    }

    private function paymentTitle(array $report): string
    {
        return ($report['personal'] ? 'Report: ' : 'Remedies PDF: ') . $report['title'];
    }
}
