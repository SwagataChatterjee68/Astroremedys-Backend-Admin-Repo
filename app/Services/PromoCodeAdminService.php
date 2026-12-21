<?php

namespace App\Services;

use App\Models\PromoCode;
use App\Models\PromoCodeUsage;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Promo code administration shared by the admin JSON API and the Admin Panel.
 * Server-side validation, safe deletion and usage reporting live here so both entry points behave the same.
 * Admin actions never depend on PROMO_CODES_ENABLED: admins can prepare codes while customer redemption is off.
 */
class PromoCodeAdminService
{
    public const MAX_PER_PAGE = 100;
    public const MAX_AMOUNT = 99999999.99;      // decimal(10,2)
    public const MAX_USAGE_LIMIT = 4294967295;  // int unsigned

    /** Both promo tables exist (the migration has run). */
    public static function schemaReady(): bool
    {
        return Schema::hasTable('promo_codes') && Schema::hasTable('promo_code_usages');
    }

    public static function perPage($value, int $default = 20): int
    {
        $n = filter_var($value, FILTER_VALIDATE_INT);
        return ($n === false || $n < 1) ? $default : min($n, self::MAX_PER_PAGE);
    }

    /** Trimmed, upper-cased, at most 64 characters; LIKE wildcards are escaped by the caller. */
    public static function searchTerm($value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }
        $term = strtoupper(trim((string) $value));
        return $term === '' ? null : mb_substr($term, 0, 64);
    }

    /** Escapes LIKE wildcards with "!" (used with ESCAPE '!', which behaves the same on MySQL and SQLite). */
    public static function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }

    /**
     * Normalises raw input: upper-cases the code, turns blank optional fields into null,
     * converts checkbox/boolean strings, de-duplicates services.
     */
    public function normalize(array $data): array
    {
        if (array_key_exists('code', $data) && is_scalar($data['code'])) {
            $data['code'] = strtoupper(trim((string) $data['code']));
        }
        foreach (['max_discount_amount', 'min_order_amount', 'total_usage_limit', 'per_user_usage_limit', 'starts_at', 'expires_at'] as $key) {
            if (array_key_exists($key, $data) && is_string($data[$key]) && trim($data[$key]) === '') {
                $data[$key] = null;
            }
        }
        foreach (['first_time_only', 'is_active'] as $key) {
            if (array_key_exists($key, $data) && is_string($data[$key])) {
                $bool = filter_var($data[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($bool !== null) {
                    $data[$key] = $bool;
                }
            }
        }
        if (isset($data['applicable_services']) && is_array($data['applicable_services'])) {
            $data['applicable_services'] = array_values(array_unique(array_map(
                fn ($s) => is_scalar($s) ? strtolower(trim((string) $s)) : $s,
                $data['applicable_services']
            )));
        }
        return $data;
    }

    public function rules(?PromoCode $promo = null): array
    {
        $req = $promo ? 'sometimes|required' : 'required';
        $unique = Rule::unique('promo_codes', 'code');
        if ($promo) {
            $unique = $unique->ignore($promo->id);
        }

        return [
            'code' => array_merge(explode('|', $req), ['string', 'min:3', 'max:64', 'regex:/^[A-Z0-9_-]+$/', $unique]),
            'discount_percentage' => "$req|numeric|gt:0|lte:100",
            'max_discount_amount' => 'nullable|numeric|gt:0|max:' . self::MAX_AMOUNT,
            'min_order_amount' => 'nullable|numeric|min:0|max:' . self::MAX_AMOUNT,
            'total_usage_limit' => 'nullable|integer|min:1|max:' . self::MAX_USAGE_LIMIT,
            'per_user_usage_limit' => 'nullable|integer|min:1|max:' . self::MAX_USAGE_LIMIT,
            'applicable_services' => "$req|array|min:1",
            'applicable_services.*' => ['required', 'string', 'distinct', Rule::in(PromoCodeService::ELIGIBLE_SERVICES)],
            'first_time_only' => 'nullable|boolean',
            'starts_at' => "$req|date",
            'expires_at' => "$req|date",
            'is_active' => 'nullable|boolean',
        ];
    }

    public static function messages(): array
    {
        return [
            'code.regex' => 'Promo code may contain only letters, numbers, hyphens and underscores.',
            'discount_percentage.gt' => 'Discount percentage must be greater than 0.',
            'discount_percentage.lte' => 'Discount percentage cannot exceed 100.',
            'max_discount_amount.gt' => 'Maximum discount amount must be greater than 0 (leave blank for no cap).',
            'applicable_services.*.in' => 'Applicable services must be Puja, Consultation, Reiki or Astro Shop.',
        ];
    }

    /** @return array{ok: bool, promo?: PromoCode, errors?: \Illuminate\Support\MessageBag} */
    public function create(array $input): array
    {
        $data = $this->normalize($input);
        $validator = Validator::make($data, $this->rules(), self::messages());
        $this->addDateRule($validator, $data, null);
        if ($validator->fails()) {
            return ['ok' => false, 'errors' => $validator->errors()];
        }

        $promo = PromoCode::create([
            'code' => $data['code'],
            'discount_percentage' => round((float) $data['discount_percentage'], 2),
            'max_discount_amount' => isset($data['max_discount_amount']) ? round((float) $data['max_discount_amount'], 2) : null,
            'min_order_amount' => round((float) ($data['min_order_amount'] ?? 0), 2),
            'total_usage_limit' => isset($data['total_usage_limit']) ? (int) $data['total_usage_limit'] : null,
            'per_user_usage_limit' => isset($data['per_user_usage_limit']) ? (int) $data['per_user_usage_limit'] : 1,
            'applicable_services' => $data['applicable_services'],
            'first_time_only' => (bool) ($data['first_time_only'] ?? false),
            'starts_at' => Carbon::parse($data['starts_at']),
            'expires_at' => Carbon::parse($data['expires_at']),
            'is_active' => array_key_exists('is_active', $data) && $data['is_active'] !== null ? (bool) $data['is_active'] : true,
        ]);

        return ['ok' => true, 'promo' => $promo];
    }

    /**
     * Updates only the fields present in $input. Once a code has any usage record its code text is locked,
     * so usage history and order rows keep pointing at the same code.
     *
     * @return array{ok: bool, promo?: PromoCode, errors?: \Illuminate\Support\MessageBag}
     */
    public function update(PromoCode $promo, array $input): array
    {
        $data = $this->normalize($input);
        $validator = Validator::make($data, $this->rules($promo), self::messages());
        $this->addDateRule($validator, $data, $promo);
        $validator->after(function ($v) use ($promo, $data) {
            if (isset($data['code']) && is_string($data['code']) && $data['code'] !== $promo->code && $promo->usages()->exists()) {
                $v->errors()->add('code', 'The promo code text cannot be changed after it has been used or reserved.');
            }
        });
        if ($validator->fails()) {
            return ['ok' => false, 'errors' => $validator->errors()];
        }

        if (array_key_exists('code', $data)) {
            $promo->code = $data['code'];
        }
        if (array_key_exists('discount_percentage', $data)) {
            $promo->discount_percentage = round((float) $data['discount_percentage'], 2);
        }
        if (array_key_exists('max_discount_amount', $data)) {
            $promo->max_discount_amount = $data['max_discount_amount'] === null ? null : round((float) $data['max_discount_amount'], 2);
        }
        if (array_key_exists('min_order_amount', $data)) {
            $promo->min_order_amount = round((float) ($data['min_order_amount'] ?? 0), 2);
        }
        if (array_key_exists('total_usage_limit', $data)) {
            $promo->total_usage_limit = $data['total_usage_limit'] === null ? null : (int) $data['total_usage_limit'];
        }
        if (array_key_exists('per_user_usage_limit', $data)) {
            $promo->per_user_usage_limit = $data['per_user_usage_limit'] === null ? 1 : (int) $data['per_user_usage_limit'];
        }
        if (array_key_exists('applicable_services', $data)) {
            $promo->applicable_services = $data['applicable_services'];
        }
        if (array_key_exists('first_time_only', $data)) {
            $promo->first_time_only = (bool) $data['first_time_only'];
        }
        if (array_key_exists('starts_at', $data)) {
            $promo->starts_at = Carbon::parse($data['starts_at']);
        }
        if (array_key_exists('expires_at', $data)) {
            $promo->expires_at = Carbon::parse($data['expires_at']);
        }
        if (array_key_exists('is_active', $data) && $data['is_active'] !== null) {
            $promo->is_active = (bool) $data['is_active'];
        }
        $promo->save();

        return ['ok' => true, 'promo' => $promo->fresh()];
    }

    /**
     * Deletes a promo code only when it has no usage rows at all (reserved, used or released).
     * Otherwise it is deactivated, because deleting would cascade-delete its usage history
     * (including reservations of customers who are paying right now).
     *
     * @return array{deleted: bool, deactivated: bool, message: string}
     */
    public function delete(PromoCode $promo): array
    {
        return DB::transaction(function () use ($promo) {
            $locked = PromoCode::whereKey($promo->id)->lockForUpdate()->first();
            if (!$locked) {
                return ['deleted' => false, 'deactivated' => false, 'message' => 'Promo code not found.'];
            }
            if (PromoCodeUsage::where('promo_code_id', $locked->id)->exists()) {
                $locked->is_active = false;
                $locked->save();
                return [
                    'deleted' => false,
                    'deactivated' => true,
                    'message' => 'Promo code has usage history and was deactivated instead of deleted.',
                ];
            }
            $locked->delete();
            return ['deleted' => true, 'deactivated' => false, 'message' => 'Promo code deleted successfully.'];
        });
    }

    public function setActive(PromoCode $promo, ?bool $active = null): PromoCode
    {
        $promo->is_active = $active ?? !$promo->is_active;
        $promo->save();
        return $promo;
    }

    /** Listing query with usage counters. Filters: search (code), status (active|inactive), service. */
    public function listQuery(array $filters = []): Builder
    {
        $now = Carbon::now();
        $query = PromoCode::query()->withCount([
            'usages as used_count' => fn ($q) => $q->where('status', PromoCodeUsage::STATUS_USED),
            'usages as reserved_count' => fn ($q) => $q->where('status', PromoCodeUsage::STATUS_RESERVED)
                ->where(fn ($w) => $w->whereNull('reservation_expires_at')->orWhere('reservation_expires_at', '>=', $now)),
            'usages as usage_rows_count',
        ]);

        if ($term = self::searchTerm($filters['search'] ?? null)) {
            $query->whereRaw("code LIKE ? ESCAPE '!'", ['%' . self::escapeLike($term) . '%']);
        }
        $status = is_scalar($filters['status'] ?? null) ? strtolower((string) $filters['status']) : '';
        if (in_array($status, ['active', '1', 'true'], true)) {
            $query->where('is_active', true);
        } elseif (in_array($status, ['inactive', '0', 'false'], true)) {
            $query->where('is_active', false);
        }
        if (is_scalar($filters['service'] ?? null) && ($svc = PromoCodeService::normalizeServiceType((string) $filters['service']))) {
            if ($query->getConnection()->getDriverName() === 'mysql') {
                $query->whereJsonContains('applicable_services', $svc);
            } else {
                // $svc is from a fixed whitelist, so the quoted token is an exact match inside the JSON array.
                $query->where('applicable_services', 'like', '%"' . $svc . '"%');
            }
        }

        return $query->orderByDesc('id');
    }

    /** Totals for one promo: used/reserved/released counts, distinct customers, discount given. */
    public function usageSummary(PromoCode $promo): array
    {
        $now = Carbon::now();
        $base = PromoCodeUsage::where('promo_code_id', $promo->id);
        return [
            'used' => (clone $base)->where('status', PromoCodeUsage::STATUS_USED)->count(),
            'reserved' => (clone $base)->where('status', PromoCodeUsage::STATUS_RESERVED)
                ->where(fn ($w) => $w->whereNull('reservation_expires_at')->orWhere('reservation_expires_at', '>=', $now))->count(),
            'released' => (clone $base)->where('status', PromoCodeUsage::STATUS_RELEASED)->count(),
            'customers' => (clone $base)->where('status', PromoCodeUsage::STATUS_USED)->distinct()->count('user_id'),
            'discount_given' => round((float) (clone $base)->where('status', PromoCodeUsage::STATUS_USED)->sum('discount_amount'), 2),
        ];
    }

    /** Per-customer counts for one promo, most redemptions first. */
    public function perUserUsage(PromoCode $promo, int $limit = 50)
    {
        $now = Carbon::now()->toDateTimeString();
        return PromoCodeUsage::query()
            ->from('promo_code_usages as u')
            ->leftJoin('users', 'users.id', '=', 'u.user_id')
            ->where('u.promo_code_id', $promo->id)
            ->groupBy('u.user_id', 'users.name', 'users.contactNo')
            ->selectRaw('u.user_id, users.name as user_name, users.contactNo as user_contact')
            ->selectRaw("SUM(CASE WHEN u.status = 'USED' THEN 1 ELSE 0 END) as used_count")
            ->selectRaw("SUM(CASE WHEN u.status = 'RESERVED' AND (u.reservation_expires_at IS NULL OR u.reservation_expires_at >= ?) THEN 1 ELSE 0 END) as reserved_count", [$now])
            ->selectRaw("SUM(CASE WHEN u.status = 'USED' THEN u.discount_amount ELSE 0 END) as discount_total")
            ->selectRaw('MAX(u.created_at) as last_used_at')
            ->orderByDesc('used_count')
            ->orderByDesc('last_used_at')
            ->limit($limit)
            ->get();
    }

    /** Usage history rows for one promo, newest first. Filter: status (RESERVED|USED|RELEASED). */
    public function usageHistory(PromoCode $promo, array $filters = [], int $perPage = 20)
    {
        $query = PromoCodeUsage::query()
            ->from('promo_code_usages as u')
            ->leftJoin('users', 'users.id', '=', 'u.user_id')
            ->where('u.promo_code_id', $promo->id)
            ->select('u.*', 'users.name as user_name', 'users.contactNo as user_contact');

        $status = is_scalar($filters['status'] ?? null) ? strtoupper((string) $filters['status']) : '';
        if (in_array($status, [PromoCodeUsage::STATUS_RESERVED, PromoCodeUsage::STATUS_USED, PromoCodeUsage::STATUS_RELEASED], true)) {
            $query->where('u.status', $status);
        }

        return $query->orderByDesc('u.id')->paginate(self::perPage($perPage));
    }

    private function addDateRule($validator, array $data, ?PromoCode $promo): void
    {
        $validator->after(function ($v) use ($data, $promo) {
            if ($v->errors()->hasAny(['starts_at', 'expires_at'])) {
                return;
            }
            try {
                $starts = array_key_exists('starts_at', $data) ? Carbon::parse($data['starts_at']) : $promo?->starts_at;
                $expires = array_key_exists('expires_at', $data) ? Carbon::parse($data['expires_at']) : $promo?->expires_at;
            } catch (\Throwable $e) {
                $v->errors()->add('expires_at', 'Invalid start or expiry date.');
                return;
            }
            if ($starts && $expires && $expires->lte($starts)) {
                $v->errors()->add('expires_at', 'Expiry date must be later than start date.');
            }
        });
    }
}
