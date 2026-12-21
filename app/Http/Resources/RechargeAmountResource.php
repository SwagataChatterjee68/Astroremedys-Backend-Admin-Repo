<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RechargeAmountResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $amount = round((float) $this->amount, 2);
        $amountUsd = $this->amount_usd;
        $cashbackPct = round((float) ($this->cashback ?? 0), 2);
        $cashbackAmount = round($amount * ($cashbackPct / 100), 2);
        $totalCredited = round($amount + $cashbackAmount, 2);

        $gstPercent = 0.0;
        if (Schema::hasTable('systemflag')) {
            $gstPercent = round((float) (DB::table('systemflag')->where('name', 'Gst')->value('value') ?? 0), 2);
        }
        $gstAmount = round($amount * ($gstPercent / 100), 2);
        $finalPayable = round($amount + $gstAmount, 2);

        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'amount_usd' => $amountUsd,
            'cashback' => $this->cashback,
            'cashback_percentage' => $cashbackPct,
            'cashback_amount' => $cashbackAmount,
            'total_credited_amount' => $totalCredited,
            'gst_percent' => $gstPercent,
            'gst_amount' => $gstAmount,
            'final_payable_amount' => $finalPayable,
            'currency' => 'INR',
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
