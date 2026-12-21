<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureApiAdmin;
use App\Models\PromoCode;
use App\Services\PromoCodeAdminService;
use App\Services\PromoCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Admin Panel (session/web) promo code management.
 * Access: logged in on the web guard AND an admin (user_roles.roleId = 1, same rule as the admin API).
 * Changes also need the matching admin-panel permission (add / edit / status / delete).
 * Customer redemption (PROMO_CODES_ENABLED) is independent: codes can be prepared while it is off.
 */
class PromoCodeAdminController extends Controller
{
    private const PER_PAGE = 15;

    private const ACTION_PERMISSIONS = [
        'store' => 'add',
        'update' => 'edit',
        'toggleStatus' => 'status',
        'destroy' => 'delete',
    ];

    public function __construct(private readonly PromoCodeAdminService $admin)
    {
        $this->middleware(function (Request $request, $next) {
            if (!Auth::guard('web')->check()) {
                return redirect('/admin/login');
            }
            $userId = (int) Auth::guard('web')->id();
            if (!EnsureApiAdmin::isAdmin($userId)) {
                return redirect()->route('no.permission');
            }
            $action = $request->route()?->getActionMethod();
            $needed = self::ACTION_PERMISSIONS[$action] ?? null;
            if ($needed && !$this->hasPermission($userId, $needed)) {
                return redirect()->route('no.permission');
            }
            if (!PromoCodeAdminService::schemaReady()) {
                return redirect()->route('dashboard')->with('error', 'Promo code management is not available yet.');
            }
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $filters = [
            'search' => PromoCodeAdminService::searchTerm($request->query('search')),
            'status' => in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : null,
            'service' => in_array($request->query('service'), PromoCodeService::ELIGIBLE_SERVICES, true) ? $request->query('service') : null,
        ];

        $promos = $this->admin->listQuery($filters)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('pages.promo-codes', [
            'promos' => $promos,
            'filters' => $filters,
            'services' => self::serviceLabels(),
            'customerRedemptionEnabled' => PromoCodeService::isEnabled(),
            'can' => $this->permissionsFor((int) Auth::guard('web')->id()),
        ]);
    }

    public function store(Request $request)
    {
        $result = $this->admin->create($this->formInput($request));
        if (!$result['ok']) {
            return back()->withErrors($result['errors'])->withInput()->with('promo_form', 'create')->with('error', $result['errors']->first());
        }
        return redirect()->route('promo-codes')->with('success', 'Promo code ' . $result['promo']->code . ' created.');
    }

    public function update(Request $request, int $id)
    {
        $promo = PromoCode::find($id);
        if (!$promo) {
            return redirect()->route('promo-codes')->with('error', 'Promo code not found.');
        }
        $result = $this->admin->update($promo, $this->formInput($request));
        if (!$result['ok']) {
            return back()->withErrors($result['errors'])->withInput()->with('promo_form', 'edit-' . $promo->id)->with('error', $result['errors']->first());
        }
        return back()->with('success', 'Promo code ' . $result['promo']->code . ' updated.');
    }

    public function toggleStatus(Request $request, int $id)
    {
        $promo = PromoCode::find($id);
        if (!$promo) {
            return redirect()->route('promo-codes')->with('error', 'Promo code not found.');
        }
        $promo = $this->admin->setActive($promo);
        return back()->with('success', 'Promo code ' . $promo->code . ($promo->is_active ? ' activated.' : ' deactivated.'));
    }

    public function destroy(int $id)
    {
        $promo = PromoCode::find($id);
        if (!$promo) {
            return redirect()->route('promo-codes')->with('error', 'Promo code not found.');
        }
        $code = $promo->code;
        $result = $this->admin->delete($promo);
        return redirect()->route('promo-codes')->with('success', $result['deleted']
            ? "Promo code $code deleted."
            : "Promo code $code has usage history, so it was deactivated instead of deleted.");
    }

    public function usage(Request $request, int $id)
    {
        $promo = PromoCode::find($id);
        if (!$promo) {
            return redirect()->route('promo-codes')->with('error', 'Promo code not found.');
        }
        $status = in_array($request->query('status'), ['RESERVED', 'USED', 'RELEASED'], true) ? $request->query('status') : null;

        return view('pages.promo-code-usage', [
            'promo' => $promo,
            'summary' => $this->admin->usageSummary($promo),
            'perUser' => $this->admin->perUserUsage($promo),
            'usages' => $this->admin->usageHistory($promo, ['status' => $status], self::PER_PAGE)->withQueryString(),
            'status' => $status,
            'services' => self::serviceLabels(),
        ]);
    }

    public static function serviceLabels(): array
    {
        return ['puja' => 'Puja', 'consultation' => 'Consultation', 'reiki' => 'Reiki', 'astro_shop' => 'Astro Shop'];
    }

    /** Only the promo fields; checkboxes that are unticked are sent as false. */
    private function formInput(Request $request): array
    {
        $data = $request->only([
            'code', 'discount_percentage', 'max_discount_amount', 'min_order_amount',
            'total_usage_limit', 'per_user_usage_limit', 'applicable_services', 'starts_at', 'expires_at',
        ]);
        if (!array_key_exists('applicable_services', $data)) {
            $data['applicable_services'] = [];
        }
        $data['first_time_only'] = $request->boolean('first_time_only');
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }

    private function permissionsFor(int $userId): array
    {
        $names = DB::table('role_has_permissions')
            ->join('permissions', 'role_has_permissions.permission_id', '=', 'permissions.id')
            ->join('user_roles', 'role_has_permissions.role_id', '=', 'user_roles.roleId')
            ->where('user_roles.userId', $userId)
            ->pluck('permissions.name')
            ->all();
        $all = ['add', 'edit', 'status', 'delete'];
        return array_fill_keys(array_values(array_intersect($all, $names)), true) + array_fill_keys($all, false);
    }

    private function hasPermission(int $userId, string $permission): bool
    {
        return $this->permissionsFor($userId)[$permission] ?? false;
    }
}
