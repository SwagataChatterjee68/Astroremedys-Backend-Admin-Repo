<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashbackSetting;
use App\Models\CashbackSettingAudit;
use App\Services\CashbackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class CashbackSettingController extends Controller
{
    public function index()
    {
        if (!Auth::guard('web')->check()) {
            return redirect(LOGINPATH);
        }

        $settings = Schema::hasTable('cashback_settings')
            ? CashbackSetting::orderBy('id')->get()
            : collect();
        $audits = Schema::hasTable('cashback_setting_audits')
            ? CashbackSettingAudit::orderByDesc('id')->limit(50)->get()
            : collect();

        return view('pages.cashback-settings', compact('settings', 'audits'));
    }

    public function update(Request $request)
    {
        if (!Auth::guard('web')->check()) {
            return $request->expectsJson()
                ? response()->json(['error' => 'Unauthorized', 'status' => 401], 401)
                : redirect(LOGINPATH);
        }

        $validator = Validator::make($request->all(), [
            'service_key' => 'required|string|in:' . implode(',', array_keys(CashbackService::SERVICES)),
            'is_enabled' => 'required|boolean',
            'percentage' => 'required|numeric|min:0|max:100',
            'min_order_amount' => 'nullable|numeric|min:0|max:1000000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()->toArray(),
                'status' => 422,
            ], 422);
        }

        $admin = Auth::guard('web')->user();
        $newEnabled = (bool) $request->boolean('is_enabled');
        $newPct = round((float) $request->input('percentage'), 2);
        $hasMinInput = $request->has('min_order_amount') && $request->input('min_order_amount') !== null && $request->input('min_order_amount') !== '';
        $newMinAmount = $hasMinInput ? round((float) $request->input('min_order_amount'), 2) : null;
        $serviceKey = (string) $request->input('service_key');

        $setting = DB::transaction(function () use ($serviceKey, $newEnabled, $newPct, $newMinAmount, $admin) {
            $existing = CashbackSetting::where('service_key', $serviceKey)->lockForUpdate()->first();
            $oldEnabled = $existing ? (bool) $existing->is_enabled : null;
            $oldPct = $existing ? (float) $existing->percentage : null;
            $oldMinAmount = $existing ? (float) ($existing->min_order_amount ?? 500.00) : null;
            $finalMinAmount = $newMinAmount ?? ($oldMinAmount ?? 500.00);

            $payload = [
                'service_label' => CashbackService::SERVICES[$serviceKey] ?? $serviceKey,
                'is_enabled' => $newEnabled,
                'percentage' => $newPct,
                'updated_by' => $admin?->id,
            ];
            if (Schema::hasColumn('cashback_settings', 'min_order_amount')) {
                $payload['min_order_amount'] = $finalMinAmount;
            }

            $updated = CashbackSetting::updateOrCreate(
                ['service_key' => $serviceKey],
                $payload
            );

            if (Schema::hasTable('cashback_setting_audits')) {
                $auditPayload = [
                    'service_key' => $serviceKey,
                    'old_enabled' => $oldEnabled,
                    'new_enabled' => $newEnabled,
                    'old_percentage' => $oldPct,
                    'new_percentage' => $newPct,
                    'changed_by' => $admin?->id,
                    'changed_by_name' => $admin?->name ?? 'Admin',
                ];
                if (Schema::hasColumn('cashback_setting_audits', 'old_min_amount')) {
                    $auditPayload['old_min_amount'] = $oldMinAmount;
                    $auditPayload['new_min_amount'] = $finalMinAmount;
                }
                CashbackSettingAudit::create($auditPayload);
            }

            return $updated;
        });

        return response()->json([
            'success' => 'Cashback setting updated successfully.',
            'setting' => $setting,
            'status' => 200,
        ], 200);
    }
}

