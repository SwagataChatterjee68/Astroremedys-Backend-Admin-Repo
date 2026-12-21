<?php

namespace App\Http\Controllers\API\Astrologer;

use App\Http\Controllers\Controller;
use App\Models\AstrologerModel\WithDrawRequest;
use App\Models\AstrologerModel\Astrologer;
use App\Models\UserModel\UserWallet;
use App\Models\AdminModel\SystemFlag;
use App\Models\WalletTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WalletController extends Controller
{
    public static function computeAstrologerSummary(int $astrologerId, int $userId): array
    {
        $userWallet = UserWallet::where('userId', $userId)->first();
        $walletAmount = $userWallet ? round((float) $userWallet->amount, 2) : 0.0;

        $totalReleased = round((float) DB::table('withdrawrequest')
            ->where('astrologerId', '=', $astrologerId)
            ->where('status', '=', 'Released')
            ->sum('withdrawAmount'), 2);

        $totalPending = round((float) DB::table('withdrawrequest')
            ->where('astrologerId', '=', $astrologerId)
            ->where('status', '=', 'Pending')
            ->sum('withdrawAmount'), 2);

        // Pending withdrawals are deducted from user_wallets at request creation (WithDrawController::sendWithdrawRequest)
        // and Cancelled/Rejected withdrawals are excluded.
        $totalWithdrawn = round($totalReleased + $totalPending, 2);
        $totalEarning = round($walletAmount + $totalWithdrawn, 2);

        return [
            'walletAmount' => $walletAmount,
            'totalWalletAmount' => $walletAmount,
            'totalReleased' => $totalReleased,
            'totalPending' => $totalPending,
            'totalWithdrawn' => $totalWithdrawn,
            'totalEarning' => $totalEarning,
        ];
    }

    /**
     * Read-only enrichment of WalletTransaction rows with Call/VideoCall/Chat/Gift metadata.
     * For historical Call/VideoCall rows with NULL callId, performs deterministic single-match lookup;
     * ambiguous or unmatched rows receive a neutral 'Call earning' label (never 'Received gift').
     */
    public static function enrichWalletTransactionMetadata($transactions)
    {
        if (!$transactions || count($transactions) === 0) {
            return $transactions;
        }

        $astroIdsNeedingCallLookup = [];
        foreach ($transactions as $tx) {
            if (in_array($tx->transactionType, ['Call', 'VideoCall'], true) && empty($tx->callId) && !empty($tx->astrologerId)) {
                $astroIdsNeedingCallLookup[(int) $tx->astrologerId] = true;
            }
        }

        $candidateCallsByAstro = [];
        if (!empty($astroIdsNeedingCallLookup)) {
            $callRows = DB::table('callrequest')
                ->leftJoin('users as cu', 'cu.id', '=', 'callrequest.userId')
                ->whereIn('callrequest.astrologerId', array_keys($astroIdsNeedingCallLookup))
                ->select(
                    'callrequest.id',
                    'callrequest.astrologerId',
                    'callrequest.userId',
                    'callrequest.callStatus',
                    'callrequest.call_type',
                    'callrequest.callRate',
                    'callrequest.rate_per_minute',
                    'callrequest.call_started_at',
                    'callrequest.call_ended_at',
                    'callrequest.created_at',
                    'callrequest.updated_at',
                    'cu.name as customer_name'
                )
                ->get();

            foreach ($callRows as $c) {
                $candidateCallsByAstro[(int) $c->astrologerId][] = $c;
            }
        }

        foreach ($transactions as $tx) {
            $tx->asInr();
            $tx->inr_amount = $tx->inr_amount;

            $raw = $tx->getRawOriginal('amount');
            $orderStatus = strtolower((string) ($tx->linkedOrderStatus ?? ''));
            $orderCancelled = in_array($orderStatus, ['cancelled', 'failed', 'rejected'], true);
            $isCommitted = is_numeric($raw) && (float) $raw > 0
                && !empty($tx->transactionType)
                && !empty($tx->userId)
                && !$orderCancelled;

            if ($isCommitted) {
                $tx->paymentStatus = $tx->paymentStatus ?? 'success';
                $tx->status = $tx->status ?? 'Completed';
            }

            if (in_array($tx->transactionType, ['Call', 'VideoCall'], true)) {
                if (!empty($tx->callId)) {
                    $tx->callId = (int) $tx->callId;
                    $tx->name = $tx->linkedCallUserName ?? $tx->createdByUserName ?? 'Call earning';
                    $tx->totalMin = 1;
                } else {
                    $matched = null;
                    $astroId = (int) ($tx->astrologerId ?? 0);
                    $txTs = !empty($tx->created_at) ? Carbon::parse($tx->created_at)->timestamp : null;
                    if ($astroId > 0 && $txTs !== null && !empty($candidateCallsByAstro[$astroId])) {
                        $wantVideo = $tx->transactionType === 'VideoCall';
                        $matches = [];
                        foreach ($candidateCallsByAstro[$astroId] as $c) {
                            $isVideo = (int) ($c->call_type ?? 10) === 11;
                            if ($isVideo !== $wantVideo) {
                                continue;
                            }
                            if (($c->callStatus ?? '') !== 'Completed') {
                                continue;
                            }
                            $startStr = $c->call_started_at ?? $c->created_at;
                            $endStr = $c->call_ended_at ?? $c->updated_at ?? $startStr;
                            if (!$startStr) {
                                continue;
                            }
                            $startTs = Carbon::parse($startStr)->timestamp - 5;
                            $endTs = Carbon::parse($endStr)->timestamp + 15;
                            if ($txTs < $startTs || $txTs > $endTs) {
                                continue;
                            }
                            $rate = (float) ($c->rate_per_minute ?? $c->callRate ?? 0);
                            if ($rate > 0 && is_numeric($raw)) {
                                $expectedAstro = round($rate * 0.70, 2);
                                if (abs($expectedAstro - (float) $raw) > 0.5 && abs($rate - (float) $raw) > 0.5) {
                                    continue;
                                }
                            }
                            $matches[] = $c;
                        }
                        if (count($matches) === 1) {
                            $matched = $matches[0];
                        }
                    }

                    if ($matched) {
                        $tx->callId = (int) $matched->id;
                        $tx->name = $matched->customer_name ?? 'Call earning';
                        $tx->totalMin = 1;
                    } else {
                        $tx->callId = null;
                        $tx->name = 'Call earning';
                        $tx->totalMin = 1;
                    }
                }
            } elseif ($tx->transactionType === 'Chat') {
                $tx->name = $tx->linkedOrderUserName ?? $tx->createdByUserName ?? $tx->name ?? null;
                $tx->totalMin = $tx->linkedOrderTotalMin ?? $tx->totalMin ?? null;
            } elseif ($tx->transactionType === 'Gift') {
                $tx->name = $tx->createdByUserName ?? $tx->name ?? null;
            }

            unset(
                $tx->linkedOrderStatus,
                $tx->linkedOrderUserName,
                $tx->linkedOrderTotalMin,
                $tx->linkedCallUserName,
                $tx->createdByUserName
            );
        }

        return $transactions;
    }

    /**
     * Read-only session-wise grouping for Astrologer Wallet History.
     * Consolidates per-minute Call/VideoCall credits by exact callId and Chat credits by orderId,
     * while keeping Gifts, ambiguous/unmatched historical rows, Payments, and other types separate.
     */
    public static function groupAstrologerWalletTransactions($items): \Illuminate\Support\Collection
    {
        $collection = collect($items);
        if ($collection->isEmpty()) {
            return collect();
        }

        $callIds = [];
        $orderIds = [];
        foreach ($collection as $item) {
            $type = $item->transactionType ?? '';
            $isCredit = (int) ($item->isCredit ?? 0) === 1;
            if ($isCredit && in_array($type, ['Call', 'VideoCall'], true) && !empty($item->callId)) {
                $callIds[(int) $item->callId] = true;
            } elseif ($isCredit && $type === 'Chat' && !empty($item->orderId)) {
                $orderIds[(int) $item->orderId] = true;
            }
        }

        $callSelect = ['id', 'totalMin', 'callStatus', 'call_type'];
        if (\Illuminate\Support\Facades\Schema::hasColumn('callrequest', 'billed_minutes')) {
            $callSelect[] = 'billed_minutes';
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('callrequest', 'duration_seconds')) {
            $callSelect[] = 'duration_seconds';
        }
        $callsById = empty($callIds)
            ? collect()
            : DB::table('callrequest')
                ->whereIn('id', array_keys($callIds))
                ->select($callSelect)
                ->get()
                ->keyBy('id');

        $orderSelect = ['id', 'totalMin', 'orderStatus'];
        if (\Illuminate\Support\Facades\Schema::hasColumn('order_request', 'chatId')) {
            $orderSelect[] = 'chatId';
        }
        $ordersById = empty($orderIds)
            ? collect()
            : DB::table('order_request')
                ->whereIn('id', array_keys($orderIds))
                ->select($orderSelect)
                ->get()
                ->keyBy('id');

        $groups = [];
        foreach ($collection as $item) {
            $type = $item->transactionType ?? '';
            $isCredit = (int) ($item->isCredit ?? 0) === 1;

            if ($isCredit && in_array($type, ['Call', 'VideoCall'], true) && !empty($item->callId)) {
                $key = $type . ':call:' . (int) $item->callId;
            } elseif ($isCredit && $type === 'Chat' && !empty($item->orderId)) {
                $key = 'Chat:order:' . (int) $item->orderId;
            } else {
                $source = $item->source ?? 'wt';
                $uid = $item->id ?? spl_object_id($item);
                $key = 'raw:' . $source . ':' . $type . ':' . $uid;
            }

            $groups[$key][] = $item;
        }

        $grouped = collect();
        foreach ($groups as $key => $rows) {
            if (str_starts_with($key, 'raw:') || count($rows) === 1 && !str_contains($key, ':call:') && !str_contains($key, ':order:')) {
                $single = $rows[0];
                if (!isset($single->currency)) {
                    $single->currency = '₹';
                }
                if (!isset($single->currencyCode)) {
                    $single->currencyCode = 'INR';
                }
                $grouped->push($single);
                continue;
            }

            // Sort group rows newest-first so representative metadata uses latest timestamp
            usort($rows, function ($a, $b) {
                return strcmp((string) ($b->created_at ?? ''), (string) ($a->created_at ?? ''));
            });

            $rep = clone $rows[0];
            $totalAmount = round(array_sum(array_map(fn ($r) => (float) ($r->amount ?? 0), $rows)), 2);

            if (method_exists($rep, 'setRawAttributes')) {
                $rawAttrs = $rep->getAttributes();
                $rawAttrs['amount'] = $totalAmount;
                $rep->setRawAttributes($rawAttrs, true);
                if (method_exists($rep, 'asInr')) {
                    $rep->asInr();
                }
            } else {
                $rep->amount = $totalAmount;
            }

            $rep->inr_amount = $totalAmount;
            $rep->currency = '₹';
            $rep->currencyCode = 'INR';
            $rep->entryCount = count($rows);

            if (in_array($rep->transactionType, ['Call', 'VideoCall'], true) && !empty($rep->callId)) {
                $call = $callsById->get((int) $rep->callId);
                $verifiedMin = null;
                $secs = 0;
                $callTypeInt = $rep->transactionType === 'VideoCall' ? 11 : 10;
                if ($call) {
                    $tm = (int) ($call->totalMin ?? 0);
                    $bm = (int) ($call->billed_minutes ?? 0);
                    $verifiedMin = $tm > 0 ? $tm : ($bm > 0 ? $bm : null);
                    $secs = (int) ($call->duration_seconds ?? 0);
                    if ($secs <= 0 && $verifiedMin) {
                        $secs = $verifiedMin * 60;
                    }
                    $callTypeInt = (int) ($call->call_type ?? $callTypeInt);
                    $rep->sessionStatus = $call->callStatus ?? 'Completed';
                } else {
                    $rep->sessionStatus = 'Completed';
                }
                $rep->totalMin = $verifiedMin;
                $rep->linkedOrderTotalMin = $verifiedMin;
                $rep->call_type = $callTypeInt;
                $rep->call_type_label = $callTypeInt === 11 ? 'Video Call' : 'Audio Call';
                $rep->duration_seconds = $secs;
                $rep->formatted_duration = \App\Services\CallBillingService::formatDuration($secs);
                $rep->sessionId = (int) $rep->callId;
            } elseif ($rep->transactionType === 'Chat' && !empty($rep->orderId)) {
                $order = $ordersById->get((int) $rep->orderId);
                $chatSecs = 0;
                if ($order) {
                    $rep->sessionId = !empty($order->chatId) ? (int) $order->chatId : (int) $rep->orderId;
                    $rep->totalMin = (int) ($order->totalMin ?? $rep->totalMin ?? 0);
                    $rep->sessionStatus = $order->orderStatus ?? 'Complete';
                    if (!empty($order->chatId) && \Illuminate\Support\Facades\Schema::hasTable('chatrequest')) {
                        $chatRow = DB::table('chatrequest')->where('id', (int) $order->chatId)->first();
                        if ($chatRow) {
                            $chatSecs = (int) ($chatRow->billed_seconds ?? 0);
                            if ($chatSecs <= 0 && !empty($chatRow->active_started_at) && !empty($chatRow->billed_at)) {
                                $chatSecs = max(0, \Carbon\Carbon::parse($chatRow->active_started_at)->diffInSeconds(\Carbon\Carbon::parse($chatRow->billed_at), false));
                            }
                        }
                    }
                } else {
                    $rep->sessionId = (int) $rep->orderId;
                    $rep->sessionStatus = 'Complete';
                }
                if ($chatSecs <= 0 && !empty($rep->totalMin)) {
                    $chatSecs = (int) $rep->totalMin * 60;
                }
                $rep->duration_seconds = $chatSecs;
                $rep->formatted_duration = \App\Services\CallBillingService::formatDuration($chatSecs);
            }

            $grouped->push($rep);
        }

        return $grouped->sortByDesc('created_at')->values();
    }

    public function getAstrologerWallet(Request $request)
    {
        try {
            $astrologerId = $request->astrologerId ?? $request->astrologer_id ?? null;
            if (!$astrologerId && Auth::guard('api')->check()) {
                $astro = Astrologer::where('userId', Auth::guard('api')->id())->first();
                $astrologerId = $astro ? $astro->id : null;
            }
            if (!$astrologerId) {
                return response()->json([
                    'error' => ['astrologerId' => ['The astrologer id field is required.']],
                    'status' => 400,
                ], 400);
            }

            $astrologer = Astrologer::where('id', '=', $astrologerId)->first();
            if (!$astrologer) {
                return response()->json([
                    "message" => "No Astrologer Found",
                    'status' => 400,
                ], 400);
            }

            $summary = self::computeAstrologerSummary((int) $astrologer->id, (int) $astrologer->userId);

            $withdrawlrequest = DB::table('withdrawrequest')
                ->where('astrologerId', '=', $astrologerId)
                ->orderBy('id', 'DESC')
                ->get();

            $walletTransactions = WalletTransaction::leftJoin('order_request', 'order_request.id', '=', 'wallettransaction.orderId')
                ->leftJoin('users as order_customer', 'order_customer.id', '=', 'order_request.userId')
                ->leftJoin('callrequest', 'callrequest.id', '=', 'wallettransaction.callId')
                ->leftJoin('users as call_customer', 'call_customer.id', '=', 'callrequest.userId')
                ->leftJoin('users as created_customer', 'created_customer.id', '=', 'wallettransaction.createdBy')
                ->select(
                    'wallettransaction.*',
                    'order_request.orderStatus as linkedOrderStatus',
                    'order_request.totalMin as linkedOrderTotalMin',
                    'order_customer.name as linkedOrderUserName',
                    'call_customer.name as linkedCallUserName',
                    'created_customer.name as createdByUserName'
                )
                ->where('wallettransaction.userId', $astrologer->userId)
                ->orderBy('wallettransaction.id', 'DESC')
                ->get();

            self::enrichWalletTransactionMetadata($walletTransactions);
            $walletTransactions = self::groupAstrologerWalletTransactions($walletTransactions);

            $currency = SystemFlag::where('name', 'currencySymbol')->first();

            return response()->json([
                'status' => 200,
                'recordList' => [
                    'astrologer' => $astrologer,
                    'totalWalletAmount' => $summary['totalWalletAmount'],
                    'walletAmount' => $summary['walletAmount'],
                    'totalPending' => $summary['totalPending'],
                    'withdrawAmount' => $summary['totalReleased'],
                    'totalEarning' => $summary['totalEarning'],
                    'currency' => $currency,
                    'currencyCode' => 'INR',
                    'withdrawlrequest' => $withdrawlrequest,
                    'walletTransactions' => $walletTransactions
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function sendWithdrawRequest(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            $data = $req->only(
                'astrologerId',
                'withdrawAmount'
            );
            $validator = Validator::make($data, [
                'astrologerId' => 'required',
                'withdrawAmount' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }
            WithDrawRequest::create([
                'astrologerId' => $req->astrologerId,
                'withdrawAmount' => $req->withdrawAmount,
                'status' => 'Pending',
                'createdBy' => $id,
                'modifiedBy' => $id,
            ]);
            return response()->json([
                'message' => 'Request send to admin successfully',
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => 'Fail to send request',
                'status' => 500,
            ], 500);
        }
    }

    public function updateWithdrawRequest(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            $data = $req->only(
                'id',
                'astrologerId',
                'withdrawAmount'
            );
            $validator = Validator::make($data, [
                'id' => 'required',
                'astrologerId' => 'required',
                'withdrawAmount' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }
            $withdrawRequest = WithDrawRequest::find($req->id);
            if ($withdrawRequest) {
                $withdrawRequest->astrologerId = $req->astrologerId;
                $withdrawRequest->withdrawAmount = $req->withdrawAmount;
                $withdrawRequest->modifiedBy = $id;
                $withdrawRequest->updated_at = Carbon::now()->timestamp;
                $withdrawRequest->update();
            }
            return response()->json([
                'message' => 'Request update & send to admin successfully',
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getWithdrawRequest(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $withdrawRequest = DB::table('withdrawrequest')
                ->join('astrologers', 'astrologers.id', '=', 'withdrawrequest.astrologerId')
                ->select('withdrawrequest.*');

            DB::table('withdrawrequest')
                ->join('astrologers', 'astrologers.id', '=', 'withdrawrequest.astrologerId')
                ->count();
            return response()->json([
                'message' => 'Request send to admin successfully',
                'status' => 200,
                'recordList' => $withdrawRequest->get(),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getTotalAstrologerWallet(Request $request)
    {
        try {
            $astrologerId = $request->astrologerId ?? $request->astrologer_id ?? null;
            if (!$astrologerId && Auth::guard('api')->check()) {
                $astro = Astrologer::where('userId', Auth::guard('api')->id())->first();
                $astrologerId = $astro ? $astro->id : null;
            }
            if (!$astrologerId) {
                return response()->json([
                    'error' => ['astrologerId' => ['The astrologer id field is required.']],
                    'status' => 400,
                ], 400);
            }

            $astrologer = Astrologer::where('id', '=', $astrologerId)->first();
            if (!$astrologer) {
                return response()->json([
                    "message" => "No Astrologer Found",
                    'status' => 400,
                ], 400);
            }

            $summary = self::computeAstrologerSummary((int) $astrologer->id, (int) $astrologer->userId);

            $currency = SystemFlag::where('name', 'currencySymbol')->first();

            return response()->json([
                'status' => 200,
                'recordList' => [
                    'astrologerId' => $astrologerId,
                    'userId' => $astrologer->userId,
                    'totalWalletAmount' => $summary['totalWalletAmount'],
                    'walletAmount' => $summary['walletAmount'],
                    'totalPending' => $summary['totalPending'],
                    'withdrawAmount' => $summary['totalReleased'],
                    'totalEarning' => $summary['totalEarning'],
                    'currency' => $currency->value ?? '₹',
                    'currencyCode' => 'INR',
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }
}