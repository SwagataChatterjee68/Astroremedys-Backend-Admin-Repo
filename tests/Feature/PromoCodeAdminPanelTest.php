<?php

namespace Tests\Feature;

use App\Models\AdminModel\User as AdminUser;
use App\Models\PromoCode;
use App\Models\PromoCodeUsage;
use App\Models\UserModel\User;
use App\Services\PromoCodeService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Admin Panel (web) + admin API promo code management. In-memory SQLite only.
 */
class PromoCodeAdminPanelTest extends TestCase
{
    private int $adminId;
    private int $limitedAdminId;
    private int $demoAdminId;
    private int $customerId;
    private int $customer2Id;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('SAFETY: tests must run on in-memory SQLite');
        }
        config(['promo.enabled' => false, 'promo.reservation_ttl_minutes' => 15]);
        $this->withoutVite();
        $this->createSchema();

        $mk = fn ($name, $email, $role) => tap(DB::table('users')->insertGetId([
            'name' => $name, 'email' => $email, 'contactNo' => '98' . random_int(10000000, 99999999), 'countryCode' => '+91',
            'password' => Hash::make('secret'), 'created_at' => now(), 'updated_at' => now(),
        ]), fn ($id) => DB::table('user_roles')->insert(['userId' => $id, 'roleId' => $role]));

        $this->adminId = $mk('Admin', 'admin@test.local', 1);
        $this->limitedAdminId = $mk('Limited Admin', 'limited@test.local', 6);   // admin-like role without delete
        $this->demoAdminId = $mk('Demo Admin', 'demo@test.local', 5);
        $this->customerId = $mk('Customer One', 'c1@test.local', 3);
        $this->customer2Id = $mk('Customer Two', 'c2@test.local', 3);
        // limited admin: role 1 membership as well (admin), but permissions come only from role 6 set below
        DB::table('user_roles')->where('userId', $this->limitedAdminId)->update(['roleId' => 1]);

        foreach (['add', 'edit', 'status', 'delete'] as $i => $p) {
            DB::table('permissions')->insert(['id' => $i + 1, 'name' => $p]);
            DB::table('role_has_permissions')->insert(['role_id' => 1, 'permission_id' => $i + 1]);
        }
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name')->nullable(); $t->string('email')->nullable(); $t->string('contactNo')->nullable();
            $t->string('countryCode')->nullable(); $t->string('password')->nullable(); $t->string('profile')->nullable();
            $t->boolean('isDelete')->default(0); $t->rememberToken(); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('user_roles', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('userId'); $t->unsignedBigInteger('roleId'); });
        Schema::create('permissions', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('role_has_permissions', function (Blueprint $t) { $t->unsignedBigInteger('role_id'); $t->unsignedBigInteger('permission_id'); });
        Schema::create('systemflag', function (Blueprint $t) { $t->id(); $t->string('name'); $t->text('value')->nullable(); });
        foreach (['professionTitle' => 'Astrologer', 'AppName' => 'AstroRemedys', 'AdminLogo' => 'logo.png', 'walletType' => 'Wallet', 'coinIcon' => ''] as $n => $v) {
            DB::table('systemflag')->insert(['name' => $n, 'value' => $v]);
        }
        Schema::create('pages', function (Blueprint $t) { $t->id(); $t->string('title')->nullable(); $t->boolean('isActive')->default(1); $t->timestamps(); });
        Schema::create('teammember', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('userId'); $t->unsignedBigInteger('teamRoleId'); });
        Schema::create('adminpages', function (Blueprint $t) {
            $t->id(); $t->string('pageName'); $t->unsignedBigInteger('pageGroup')->nullable(); $t->string('icon')->nullable();
            $t->string('route')->nullable(); $t->string('displayOrder')->nullable(); $t->timestamps();
        });
        DB::table('adminpages')->insert(['pageName' => 'Promo Codes', 'icon' => 'percent', 'route' => 'promo-codes', 'displayOrder' => '9']);
        Schema::create('rolepages', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('teamRoleId'); $t->unsignedBigInteger('adminPageId'); });

        // The real production migration creates the promo tables.
        (require base_path('database/migrations/2026_11_30_200000_create_promo_codes_tables.php'))->up();
    }

    private function asWeb(int $userId): static
    {
        return $this->actingAs(AdminUser::find($userId), 'web');
    }

    private function validPayload(array $over = []): array
    {
        return array_merge([
            'code' => 'diwali20',
            'discount_percentage' => '20',
            'max_discount_amount' => '500',
            'min_order_amount' => '299',
            'total_usage_limit' => '100',
            'per_user_usage_limit' => '2',
            'applicable_services' => ['puja', 'consultation'],
            'starts_at' => now()->subHour()->format('Y-m-d\TH:i'),
            'expires_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'first_time_only' => '1',
            'is_active' => '1',
        ], $over);
    }

    private function makePromo(array $over = []): PromoCode
    {
        return PromoCode::create(array_merge([
            'code' => 'SAVE10', 'discount_percentage' => 10, 'max_discount_amount' => null, 'min_order_amount' => 0,
            'total_usage_limit' => null, 'per_user_usage_limit' => 1, 'applicable_services' => ['puja'],
            'first_time_only' => false, 'starts_at' => now()->subDay(), 'expires_at' => now()->addDays(5), 'is_active' => true,
        ], $over));
    }

    private function usage(PromoCode $p, int $userId, string $status, array $over = []): PromoCodeUsage
    {
        return PromoCodeUsage::create(array_merge([
            'promo_code_id' => $p->id, 'user_id' => $userId, 'service_type' => 'puja', 'original_amount' => 1000,
            'discount_amount' => 100, 'final_amount' => 900, 'status' => $status,
            'reservation_expires_at' => $status === 'RESERVED' ? now()->addMinutes(10) : null,
        ], $over));
    }

    // ---------------------------------------------------------------- access control

    public function test_guest_customer_and_demo_admin_are_blocked_from_every_promo_page_and_action(): void
    {
        $p = $this->makePromo();
        $requests = [
            ['get', '/admin/promo-codes'],
            ['get', "/admin/promo-codes/{$p->id}/usage"],
            ['post', '/admin/promo-codes', $this->validPayload(['code' => 'HACK1'])],
            ['post', "/admin/promo-codes/{$p->id}/update", ['discount_percentage' => 99]],
            ['post', "/admin/promo-codes/{$p->id}/status"],
            ['post', "/admin/promo-codes/{$p->id}/delete"],
        ];

        foreach ($requests as $r) {
            $this->{$r[0]}($r[1], $r[2] ?? [])->assertRedirect('/admin/login');
        }
        foreach ([$this->customerId, $this->demoAdminId] as $uid) {
            foreach ($requests as $r) {
                $this->asWeb($uid)->{$r[0]}($r[1], $r[2] ?? [])->assertRedirect(route('no.permission'));
            }
            auth('web')->logout();
        }

        $p->refresh();
        $this->assertSame(1, PromoCode::count());
        $this->assertSame(10.0, $p->discount_percentage);
        $this->assertTrue($p->is_active);
    }

    public function test_admin_without_delete_permission_cannot_delete_and_sees_no_delete_button(): void
    {
        DB::table('user_roles')->where('userId', $this->limitedAdminId)->update(['roleId' => 1]);
        // Give role 1 everything except delete for this test.
        DB::table('role_has_permissions')->where('role_id', 1)->where('permission_id', 4)->delete();
        $p = $this->makePromo();

        $this->asWeb($this->adminId)->get('/admin/promo-codes')->assertOk()->assertDontSee('pc-delete"', false)->assertDontSee('id="pc-delete-form"', false)->assertSee('pc-edit"', false);
        $this->asWeb($this->adminId)->post("/admin/promo-codes/{$p->id}/delete")->assertRedirect(route('no.permission'));
        $this->assertNotNull(PromoCode::find($p->id));
    }

    // ---------------------------------------------------------------- listing, search, pagination

    public function test_admin_list_shows_disabled_notice_codes_usage_counts_and_escapes_search(): void
    {
        $a = $this->makePromo(['code' => 'DIWALI20', 'applicable_services' => ['puja', 'astro_shop']]);
        $this->makePromo(['code' => 'NEWYEAR', 'is_active' => false]);
        $this->makePromo(['code' => 'A_B']);
        $this->usage($a, $this->customerId, 'USED');
        $this->usage($a, $this->customer2Id, 'USED');
        $this->usage($a, $this->customer2Id, 'RESERVED');
        $this->usage($a, $this->customerId, 'RESERVED', ['reservation_expires_at' => now()->subMinute()]); // stale, not counted

        $res = $this->asWeb($this->adminId)->get('/admin/promo-codes');
        $res->assertOk()
            ->assertSee('Customer redemption is <strong>OFF</strong>', false)
            ->assertSee('DIWALI20')->assertSee('NEWYEAR')->assertSee('Astro Shop')
            ->assertSee('2 used')->assertSee('1 in checkout')
            ->assertSee('Inactive');

        $this->asWeb($this->adminId)->get('/admin/promo-codes?search=diw')->assertOk()->assertSee('DIWALI20')->assertDontSee('NEWYEAR');
        // "%" and "_" are literal, not wildcards
        $this->asWeb($this->adminId)->get('/admin/promo-codes?search=%25')->assertOk()->assertSee('No promo codes match these filters');
        $this->asWeb($this->adminId)->get('/admin/promo-codes?search=_')->assertOk()->assertSee('A_B')->assertDontSee('DIWALI20');
        $this->asWeb($this->adminId)->get('/admin/promo-codes?status=inactive')->assertOk()->assertSee('NEWYEAR')->assertDontSee('DIWALI20');
        $this->asWeb($this->adminId)->get('/admin/promo-codes?service=astro_shop')->assertOk()->assertSee('DIWALI20')->assertDontSee('NEWYEAR');
        // junk filter values are ignored, not errors
        $this->asWeb($this->adminId)->get('/admin/promo-codes?status=%27or1=1&service[]=x&search[]=y&page=-5')->assertOk();
    }

    public function test_pagination_15_per_page(): void
    {
        for ($i = 1; $i <= 17; $i++) {
            $this->makePromo(['code' => sprintf('CODE%02d', $i)]);
        }
        $this->asWeb($this->adminId)->get('/admin/promo-codes')->assertOk()->assertSee('CODE17')->assertDontSee('CODE02')
            ->assertSee('Showing 1 to 15 of 17 entries');
        $this->asWeb($this->adminId)->get('/admin/promo-codes?page=2')->assertOk()->assertSee('CODE02')->assertSee('CODE01')->assertDontSee('CODE17');
    }

    // ---------------------------------------------------------------- create / validation

    public function test_admin_creates_promo_with_all_fields_while_customer_redemption_stays_disabled(): void
    {
        $this->asWeb($this->adminId)->post('/admin/promo-codes', $this->validPayload())
            ->assertRedirect(route('promo-codes'))->assertSessionHas('success');

        $p = PromoCode::firstOrFail();
        $this->assertSame('DIWALI20', $p->code);
        $this->assertSame(20.0, $p->discount_percentage);
        $this->assertSame(500.0, $p->max_discount_amount);
        $this->assertSame(299.0, $p->min_order_amount);
        $this->assertSame(100, $p->total_usage_limit);
        $this->assertSame(2, $p->per_user_usage_limit);
        $this->assertSame(['puja', 'consultation'], $p->applicable_services);
        $this->assertTrue($p->first_time_only);
        $this->assertTrue($p->is_active);
        $this->assertFalse(PromoCodeService::isEnabled());

        // optional fields blank -> no cap / unlimited / per-user 1 / min 0; unticked boxes -> false
        $this->asWeb($this->adminId)->post('/admin/promo-codes', $this->validPayload([
            'code' => 'OPEN5', 'discount_percentage' => '5', 'max_discount_amount' => '', 'min_order_amount' => '',
            'total_usage_limit' => '', 'per_user_usage_limit' => '', 'first_time_only' => null, 'is_active' => null,
            'applicable_services' => ['reiki', 'astro_shop'],
        ]))->assertRedirect(route('promo-codes'));
        $o = PromoCode::where('code', 'OPEN5')->firstOrFail();
        $this->assertNull($o->max_discount_amount);
        $this->assertNull($o->total_usage_limit);
        $this->assertSame(1, $o->per_user_usage_limit);
        $this->assertSame(0.0, $o->min_order_amount);
        $this->assertFalse($o->first_time_only);
        $this->assertFalse($o->is_active);
    }

    public function test_server_side_validation_rejects_invalid_input(): void
    {
        $this->makePromo(['code' => 'TAKEN']);
        $cases = [
            'zero percent' => [['discount_percentage' => '0'], 'discount_percentage'],
            'negative percent' => [['discount_percentage' => '-5'], 'discount_percentage'],
            'over 100 percent' => [['discount_percentage' => '100.01'], 'discount_percentage'],
            'text percent' => [['discount_percentage' => 'abc'], 'discount_percentage'],
            'negative cap' => [['max_discount_amount' => '-1'], 'max_discount_amount'],
            'zero cap' => [['max_discount_amount' => '0'], 'max_discount_amount'],
            'huge cap' => [['max_discount_amount' => '100000000'], 'max_discount_amount'],
            'negative minimum' => [['min_order_amount' => '-10'], 'min_order_amount'],
            'zero total limit' => [['total_usage_limit' => '0'], 'total_usage_limit'],
            'fraction per-user' => [['per_user_usage_limit' => '1.5'], 'per_user_usage_limit'],
            'no services' => [['applicable_services' => []], 'applicable_services'],
            'unknown service' => [['applicable_services' => ['wallet']], 'applicable_services.0'],
            'service string' => [['applicable_services' => 'puja'], 'applicable_services'],
            'expiry before start' => [['starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'expires_at' => now()->format('Y-m-d\TH:i')], 'expires_at'],
            'bad date' => [['starts_at' => 'not-a-date'], 'starts_at'],
            'spaces in code' => [['code' => 'BAD CODE'], 'code'],
            'symbols in code' => [['code' => "X';DROP"], 'code'],
            'short code' => [['code' => 'AB'], 'code'],
            'long code' => [['code' => str_repeat('A', 65)], 'code'],
            'duplicate code (case-insensitive)' => [['code' => 'taken'], 'code'],
        ];
        foreach ($cases as $label => [$over, $field]) {
            $res = $this->asWeb($this->adminId)->from('/admin/promo-codes')->post('/admin/promo-codes', $this->validPayload($over));
            $res->assertRedirect('/admin/promo-codes');
            $res->assertSessionHasErrors($field, null);
            $res->assertSessionHas('promo_form', 'create');
            $this->assertSame(1, PromoCode::count(), "Row created for invalid case: $label");
        }
    }

    // ---------------------------------------------------------------- edit / status

    public function test_admin_edits_promo_and_code_text_locks_once_used(): void
    {
        $p = $this->makePromo(['code' => 'EDITME']);
        $this->asWeb($this->adminId)->post("/admin/promo-codes/{$p->id}/update", $this->validPayload([
            'code' => 'edited1', 'discount_percentage' => '15', 'applicable_services' => ['reiki'], 'is_active' => null,
        ]))->assertSessionHas('success');
        $p->refresh();
        $this->assertSame('EDITED1', $p->code);
        $this->assertSame(15.0, $p->discount_percentage);
        $this->assertSame(['reiki'], $p->applicable_services);
        $this->assertFalse($p->is_active);

        $this->usage($p, $this->customerId, 'RELEASED');
        $res = $this->asWeb($this->adminId)->from('/admin/promo-codes')->post("/admin/promo-codes/{$p->id}/update", $this->validPayload(['code' => 'RENAMED']));
        $res->assertSessionHasErrors('code')->assertSessionHas('promo_form', 'edit-' . $p->id);
        $this->assertSame('EDITED1', $p->fresh()->code);

        // Same code + other changes still allowed after use
        $this->asWeb($this->adminId)->post("/admin/promo-codes/{$p->id}/update", $this->validPayload(['code' => 'EDITED1', 'discount_percentage' => '12']))
            ->assertSessionHasNoErrors();
        $this->assertSame(12.0, $p->fresh()->discount_percentage);

        // Invalid edit rejected, nothing saved
        $this->asWeb($this->adminId)->post("/admin/promo-codes/{$p->id}/update", $this->validPayload(['code' => 'EDITED1', 'discount_percentage' => '150']))
            ->assertSessionHasErrors('discount_percentage');
        $this->assertSame(12.0, $p->fresh()->discount_percentage);

        $this->asWeb($this->adminId)->post('/admin/promo-codes/99999/update', $this->validPayload())->assertSessionHas('error');
    }

    public function test_toggle_status(): void
    {
        $p = $this->makePromo();
        $this->asWeb($this->adminId)->post("/admin/promo-codes/{$p->id}/status")->assertSessionHas('success');
        $this->assertFalse($p->fresh()->is_active);
        $this->asWeb($this->adminId)->post("/admin/promo-codes/{$p->id}/status");
        $this->assertTrue($p->fresh()->is_active);
    }

    // ---------------------------------------------------------------- safe delete

    public function test_delete_only_unused_codes_and_never_erase_usage_history(): void
    {
        $unused = $this->makePromo(['code' => 'UNUSED']);
        $this->asWeb($this->adminId)->post("/admin/promo-codes/{$unused->id}/delete")->assertRedirect(route('promo-codes'));
        $this->assertNull(PromoCode::find($unused->id));

        foreach (['USED', 'RESERVED', 'RELEASED'] as $status) {
            $p = $this->makePromo(['code' => 'HAS' . $status]);
            $u = $this->usage($p, $this->customerId, $status);
            $this->asWeb($this->adminId)->post("/admin/promo-codes/{$p->id}/delete")->assertSessionHas('success');
            $this->assertNotNull(PromoCode::find($p->id), "$status: promo must not be deleted");
            $this->assertFalse(PromoCode::find($p->id)->is_active, "$status: promo must be deactivated");
            $this->assertNotNull(PromoCodeUsage::find($u->id), "$status: usage row must survive");
            $this->assertSame($status, PromoCodeUsage::find($u->id)->status);
        }
    }

    // ---------------------------------------------------------------- usage history

    public function test_usage_page_shows_totals_per_customer_counts_and_filters(): void
    {
        $p = $this->makePromo(['code' => 'TRACKME', 'per_user_usage_limit' => 2, 'total_usage_limit' => 10]);
        $this->usage($p, $this->customerId, 'USED', ['discount_amount' => 100, 'order_id' => 501]);
        $this->usage($p, $this->customerId, 'USED', ['discount_amount' => 50, 'booking_id' => 77, 'payment_reference' => 'order_TEST123']);
        $this->usage($p, $this->customer2Id, 'USED', ['discount_amount' => 25]);
        $this->usage($p, $this->customer2Id, 'RESERVED');
        $this->usage($p, $this->customer2Id, 'RELEASED');
        $other = $this->makePromo(['code' => 'OTHER']);
        $this->usage($other, $this->customerId, 'USED', ['discount_amount' => 999]);

        $res = $this->asWeb($this->adminId)->get("/admin/promo-codes/{$p->id}/usage");
        $res->assertOk()
            ->assertSee('TRACKME')
            ->assertSee('3 / 10')          // total uses vs limit
            ->assertSee('₹175.00')         // discount given (100 + 50 + 25), excludes other promo
            ->assertDontSee('₹999.00')
            ->assertSee('Customer One')->assertSee('Customer Two')
            ->assertSee('limit reached')   // customer one used 2 of 2
            ->assertSee('Order #501')->assertSee('Booking #77')->assertSee('order_TEST123');

        $this->asWeb($this->adminId)->get("/admin/promo-codes/{$p->id}/usage?status=RESERVED")->assertOk()
            ->assertSee('Showing 1 to 1 of 1 records');
        $this->asWeb($this->adminId)->get("/admin/promo-codes/{$p->id}/usage?status=bogus")->assertOk()
            ->assertSee('Showing 1 to 5 of 5 records');
        $this->asWeb($this->adminId)->get('/admin/promo-codes/99999/usage')->assertRedirect(route('promo-codes'));
    }

    public function test_no_route_can_modify_usage_history(): void
    {
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (!str_contains($uri, 'promo-codes')) {
                continue;
            }
            if (str_contains($uri, 'usage')) {
                $this->assertSame(['GET', 'HEAD'], array_values($route->methods()), "$uri must be read-only");
            }
        }
    }

    // ---------------------------------------------------------------- admin JSON API hardening

    public function test_admin_api_auth_guard_validation_paging_and_safe_delete(): void
    {
        $customerToken = auth('api')->login(User::find($this->customerId));
        $this->withHeader('Authorization', 'Bearer ' . $customerToken)->getJson('/api/admin/promo-codes')->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer ' . $customerToken)->postJson('/api/admin/promo-codes', $this->validPayload())->assertStatus(403);
        auth('api')->logout();
        $this->withHeaders(['Authorization' => ''])->getJson('/api/admin/promo-codes')->assertStatus(401);

        $adminToken = auth('api')->login(User::find($this->adminId));
        $h = ['Authorization' => 'Bearer ' . $adminToken];

        $this->withHeaders($h)->postJson('/api/admin/promo-codes', $this->validPayload(['discount_percentage' => 0]))->assertStatus(422);
        $created = $this->withHeaders($h)->postJson('/api/admin/promo-codes', $this->validPayload(['first_time_only' => false, 'is_active' => true]))->assertStatus(201);
        $id = $created->json('data.id');

        // null optional values no longer cause a database error
        $this->withHeaders($h)->putJson("/api/admin/promo-codes/$id", ['per_user_usage_limit' => null, 'min_order_amount' => null, 'first_time_only' => null])
            ->assertOk()->assertJsonPath('data.per_user_usage_limit', 1)->assertJsonPath('data.min_order_amount', 0);

        for ($i = 0; $i < 3; $i++) { $this->makePromo(['code' => "API$i"]); }
        $this->withHeaders($h)->getJson('/api/admin/promo-codes?per_page=100000')->assertOk()->assertJsonPath('data.per_page', 100);
        $this->withHeaders($h)->getJson('/api/admin/promo-codes?per_page=-1')->assertOk()->assertJsonPath('data.per_page', 20);
        $this->withHeaders($h)->getJson('/api/admin/promo-codes?search=%25')->assertOk()->assertJsonPath('data.total', 0);
        $this->withHeaders($h)->patchJson("/api/admin/promo-codes/$id/status", ['is_active' => 'maybe'])->assertStatus(422);

        $u = $this->usage(PromoCode::find($id), $this->customerId, 'RESERVED');
        $this->withHeaders($h)->getJson("/api/admin/promo-codes/$id/usage")->assertOk()
            ->assertJsonPath('summary.reserved', 1)->assertJsonPath('per_user.0.user_id', $this->customerId);
        $this->withHeaders($h)->deleteJson("/api/admin/promo-codes/$id")->assertOk()->assertJsonPath('deleted', false)->assertJsonPath('deactivated', true);
        $this->assertNotNull(PromoCodeUsage::find($u->id));
        $this->withHeaders($h)->getJson('/api/admin/promo-codes/abc')->assertStatus(404);

        // Schema guard: tables missing -> 503, not a database error
        Schema::drop('promo_code_usages');
        $this->withHeaders($h)->getJson('/api/admin/promo-codes')->assertStatus(503);
    }

    public function test_customer_redemption_still_disabled_while_admin_codes_exist(): void
    {
        $this->asWeb($this->adminId)->post('/admin/promo-codes', $this->validPayload(['first_time_only' => null]));
        $this->assertSame(1, PromoCode::count());
        $this->assertFalse(PromoCodeService::isEnabled());

        $token = auth('api')->login(User::find($this->customerId));
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/promo-codes/validate', ['code' => 'DIWALI20', 'service_type' => 'puja', 'package_id' => 1])
            ->assertStatus(400)->assertJsonPath('message', 'Promo codes are currently disabled.');
        $this->assertSame(0, PromoCodeUsage::count());
    }
}
