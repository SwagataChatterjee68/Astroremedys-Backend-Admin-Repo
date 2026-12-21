<?php

namespace Tests\Feature;

use App\Models\PromoCode;
use App\Models\PromoCodeUsage;
use App\Models\UserModel\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * GET /api/promo-codes/available. In-memory SQLite only.
 */
class PromoCodeAvailableOffersTest extends TestCase
{
    private User $customer;
    private User $customer2;

    private const OFFER_KEYS = ['code', 'discount_percentage', 'max_discount_amount', 'min_order_amount', 'service', 'first_time_only', 'expires_at'];

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('SAFETY: tests must run on in-memory SQLite');
        }
        config(['promo.enabled' => true, 'promo.reservation_ttl_minutes' => 15]);
        $this->createSchema();

        $this->customer = User::create(['name' => 'Customer One', 'contactNo' => '9800000001', 'countryCode' => '+91', 'password' => Hash::make('x')]);
        $this->customer2 = User::create(['name' => 'Customer Two', 'contactNo' => '9800000002', 'countryCode' => '+91', 'password' => Hash::make('x')]);
        DB::table('user_roles')->insert([['userId' => $this->customer->id, 'roleId' => 3], ['userId' => $this->customer2->id, 'roleId' => 3]]);
        DB::table('pujapackages')->insert(['id' => 1, 'package_price' => 1000.00]);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name')->nullable(); $t->string('contactNo')->nullable(); $t->string('countryCode')->nullable();
            $t->string('password')->nullable(); $t->boolean('isDelete')->default(0); $t->softDeletes(); $t->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('userId'); $t->integer('roleId'); });
        Schema::create('pages', function (Blueprint $t) { $t->id(); $t->string('title')->nullable(); $t->boolean('isActive')->default(true); });
        Schema::create('systemflag', function (Blueprint $t) { $t->id(); $t->string('name'); $t->text('value')->nullable(); });
        Schema::create('pujapackages', function (Blueprint $t) { $t->id(); $t->decimal('package_price', 10, 2); });
        // Tables read by the first-time-customer rule
        Schema::create('puja_orders', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->string('payment_status')->nullable(); $t->timestamps(); });
        Schema::create('consultation_bookings', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->string('payment_status')->nullable(); $t->integer('is_reiki')->default(0); $t->timestamps(); });
        Schema::create('order_request', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('userId'); $t->string('orderType')->nullable(); $t->string('orderStatus')->nullable(); $t->timestamps(); });
        // The real production migration creates the promo tables (and adds promo columns to the three tables above).
        (require base_path('database/migrations/2026_11_30_200000_create_promo_codes_tables.php'))->up();
    }

    private function promo(string $code, array $over = []): PromoCode
    {
        return PromoCode::create(array_merge([
            'code' => $code, 'discount_percentage' => 10, 'max_discount_amount' => null, 'min_order_amount' => 0,
            'total_usage_limit' => null, 'per_user_usage_limit' => 1, 'applicable_services' => ['puja'],
            'first_time_only' => false, 'starts_at' => now()->subDay(), 'expires_at' => now()->addDays(5), 'is_active' => true,
        ], $over));
    }

    private function usage(PromoCode $p, User $u, string $status, array $over = []): PromoCodeUsage
    {
        return PromoCodeUsage::create(array_merge([
            'promo_code_id' => $p->id, 'user_id' => $u->id, 'service_type' => 'puja', 'original_amount' => 1000,
            'discount_amount' => 100, 'final_amount' => 900, 'status' => $status,
            'reservation_expires_at' => $status === 'RESERVED' ? now()->addMinutes(10) : null,
        ], $over));
    }

    private function asCustomer(?User $u = null): static
    {
        return $this->withHeader('Authorization', 'Bearer ' . auth('api')->login($u ?? $this->customer));
    }

    private function codes($res): array
    {
        return array_column($res->json('data'), 'code');
    }

    // 1
    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/promo-codes/available?service=puja')->assertStatus(401)->assertJsonPath('message', 'Unauthenticated');
        $this->withHeader('Authorization', 'Bearer not-a-jwt')->getJson('/api/promo-codes/available?service=puja')->assertStatus(401);
    }

    // 2, 3, 4, 5, 9
    public function test_offers_are_filtered_by_service(): void
    {
        $this->promo('PUJA20', ['discount_percentage' => 20, 'applicable_services' => ['puja']]);
        $this->promo('CONSULT15', ['discount_percentage' => 15, 'applicable_services' => ['consultation']]);
        $this->promo('REIKI25', ['discount_percentage' => 25, 'applicable_services' => ['reiki']]);
        $this->promo('SHOP5', ['discount_percentage' => 5, 'applicable_services' => ['astro_shop']]);
        $this->promo('ALL10', ['discount_percentage' => 10, 'applicable_services' => ['puja', 'consultation', 'reiki', 'astro_shop']]);

        $puja = $this->asCustomer()->getJson('/api/promo-codes/available?service=puja')->assertOk()
            ->assertJsonPath('success', true)->assertJsonPath('status', 200)->assertJsonPath('service', 'puja')->assertJsonPath('count', 2);
        $this->assertSame(['PUJA20', 'ALL10'], $this->codes($puja), 'best discount first');
        $this->assertSame('puja', $puja->json('data.0.service'));

        $this->assertSame(['CONSULT15', 'ALL10'], $this->codes($this->asCustomer()->getJson('/api/promo-codes/available?service=consultation')));
        $this->assertSame(['REIKI25', 'ALL10'], $this->codes($this->asCustomer()->getJson('/api/promo-codes/available?service=reiki')));
        $this->assertSame(['ALL10', 'SHOP5'], $this->codes($this->asCustomer()->getJson('/api/promo-codes/available?service=astro_shop')));
    }

    // 6, 7, 8
    public function test_inactive_future_and_expired_offers_are_excluded(): void
    {
        $this->promo('LIVE');
        $this->promo('OFF', ['is_active' => false]);
        $this->promo('SOON', ['starts_at' => now()->addHour(), 'expires_at' => now()->addDays(3)]);
        $this->promo('GONE', ['starts_at' => now()->subDays(5), 'expires_at' => now()->subMinute()]);
        $this->assertSame(['LIVE'], $this->codes($this->asCustomer()->getJson('/api/promo-codes/available?service=puja')->assertOk()));
    }

    // 10
    public function test_total_usage_limit_reached_is_excluded_and_counts_used_plus_live_reservations(): void
    {
        $full = $this->promo('FULL', ['total_usage_limit' => 2, 'per_user_usage_limit' => 5]);
        $this->usage($full, $this->customer2, 'USED');
        $this->usage($full, $this->customer2, 'RESERVED');
        $roomy = $this->promo('ROOMY', ['total_usage_limit' => 2, 'per_user_usage_limit' => 5]);
        $this->usage($roomy, $this->customer2, 'USED');
        $this->usage($roomy, $this->customer2, 'RELEASED');                                                 // released: not counted
        $this->usage($roomy, $this->customer2, 'RESERVED', ['reservation_expires_at' => now()->subMinute()]); // stale: not counted
        $this->assertSame(['ROOMY'], $this->codes($this->asCustomer()->getJson('/api/promo-codes/available?service=puja')));
    }

    // 11, 13
    public function test_per_customer_limit_and_reserved_usage_handling(): void
    {
        $used = $this->promo('USEDUP', ['per_user_usage_limit' => 1]);
        $this->usage($used, $this->customer, 'USED');
        $held = $this->promo('HELD', ['per_user_usage_limit' => 1]);
        $this->usage($held, $this->customer, 'RESERVED');                                                   // live reservation counts
        $stale = $this->promo('STALE', ['per_user_usage_limit' => 1]);
        $this->usage($stale, $this->customer, 'RESERVED', ['reservation_expires_at' => now()->subMinute()]);
        $twice = $this->promo('TWICE', ['per_user_usage_limit' => 2]);
        $this->usage($twice, $this->customer, 'USED');
        $other = $this->promo('OTHERS', ['per_user_usage_limit' => 1]);
        $this->usage($other, $this->customer2, 'USED');                                                     // someone else's use

        $this->assertEqualsCanonicalizing(['STALE', 'TWICE', 'OTHERS'], $this->codes($this->asCustomer()->getJson('/api/promo-codes/available?service=puja')));
        $this->assertEqualsCanonicalizing(['USEDUP', 'HELD', 'STALE', 'TWICE'], $this->codes($this->asCustomer($this->customer2)->getJson('/api/promo-codes/available?service=puja')));

        // Listing is read-only: the stale reservation is not rewritten
        $this->assertSame('RESERVED', PromoCodeUsage::where('promo_code_id', $stale->id)->value('status'));
    }

    // 12
    public function test_first_time_only_offers(): void
    {
        $this->promo('WELCOME', ['first_time_only' => true]);
        $this->promo('EVERYONE');

        $res = $this->asCustomer()->getJson('/api/promo-codes/available?service=puja')->assertOk();
        $this->assertEqualsCanonicalizing(['WELCOME', 'EVERYONE'], $this->codes($res));
        $this->assertTrue(collect($res->json('data'))->firstWhere('code', 'WELCOME')['first_time_only']);

        DB::table('puja_orders')->insert(['user_id' => $this->customer->id, 'payment_status' => 'Paid']);
        $this->assertSame(['EVERYONE'], $this->codes($this->asCustomer()->getJson('/api/promo-codes/available?service=puja')));

        // A customer whose only history is a cancelled shop order is still first-time
        DB::table('order_request')->insert(['userId' => $this->customer2->id, 'orderType' => 'astromall', 'orderStatus' => 'Cancelled']);
        $this->assertContains('WELCOME', $this->codes($this->asCustomer($this->customer2)->getJson('/api/promo-codes/available?service=puja')));
        DB::table('consultation_bookings')->insert(['user_id' => $this->customer2->id, 'payment_status' => 'paid']);
        $this->assertNotContains('WELCOME', $this->codes($this->asCustomer($this->customer2)->getJson('/api/promo-codes/available?service=puja')));
    }

    // 14
    public function test_minimum_order_amount(): void
    {
        $this->promo('MIN500', ['min_order_amount' => 500]);
        $this->promo('NOMIN', ['min_order_amount' => 0]);

        $all = $this->asCustomer()->getJson('/api/promo-codes/available?service=puja')->assertOk()->assertJsonPath('order_amount', null);
        $this->assertEqualsCanonicalizing(['MIN500', 'NOMIN'], $this->codes($all));
        $this->assertEquals(500, collect($all->json('data'))->firstWhere('code', 'MIN500')['min_order_amount']);

        $this->assertSame(['NOMIN'], $this->codes($this->asCustomer()->getJson('/api/promo-codes/available?service=puja&order_amount=499.99')));
        $this->assertEqualsCanonicalizing(['MIN500', 'NOMIN'], $this->codes($this->asCustomer()->getJson('/api/promo-codes/available?service=puja&order_amount=500')
            ->assertJsonPath('order_amount', 500)));
        $this->asCustomer()->getJson('/api/promo-codes/available?service=puja&order_amount=-1')->assertStatus(422);
        $this->asCustomer()->getJson('/api/promo-codes/available?service=puja&order_amount=abc')->assertStatus(422);
    }

    // 15
    public function test_invalid_service_parameter(): void
    {
        foreach (['', 'wallet', 'PUJA', 'shop', 'puja%27--'] as $bad) {
            $this->asCustomer()->getJson('/api/promo-codes/available?service=' . urlencode($bad))
                ->assertStatus(422)->assertJsonPath('success', false)->assertJsonStructure(['message', 'errors' => ['service']]);
        }
        $this->asCustomer()->getJson('/api/promo-codes/available')->assertStatus(422)->assertJsonPath('message', 'The service field is required.');
        $this->asCustomer()->getJson('/api/promo-codes/available?service[]=puja')->assertStatus(422);
    }

    // 16
    public function test_empty_offer_list_is_a_success(): void
    {
        $this->promo('SHOPONLY', ['applicable_services' => ['astro_shop']]);
        $this->asCustomer()->getJson('/api/promo-codes/available?service=reiki')->assertOk()
            ->assertExactJson([
                'success' => true, 'status' => 200, 'message' => 'No promo offers are available right now.',
                'service' => 'reiki', 'order_amount' => null, 'count' => 0, 'data' => [],
            ]);
    }

    // 17
    public function test_feature_flag_disabled_exposes_no_offers(): void
    {
        $this->promo('HIDDEN');
        config(['promo.enabled' => false]);
        $this->asCustomer()->getJson('/api/promo-codes/available?service=puja')->assertStatus(400)
            ->assertExactJson(['success' => false, 'status' => 400, 'message' => 'Promo codes are currently disabled.']);
    }

    // 18
    public function test_only_customer_safe_fields_are_returned(): void
    {
        $p = $this->promo('SAFE', ['max_discount_amount' => 300, 'min_order_amount' => 250, 'total_usage_limit' => 100, 'per_user_usage_limit' => 3,
            'expires_at' => now()->addDays(2)->setTime(23, 59, 0)]);
        $this->usage($p, $this->customer2, 'USED', ['payment_reference' => 'order_SECRET123', 'booking_id' => 4242, 'order_id' => 9191]);

        $res = $this->asCustomer()->getJson('/api/promo-codes/available?service=puja')->assertOk();
        $offer = $res->json('data.0');
        $this->assertSame(self::OFFER_KEYS, array_keys($offer));
        $this->assertSame('SAFE', $offer['code']);
        $this->assertEquals(10, $offer['discount_percentage']);
        $this->assertEquals(300, $offer['max_discount_amount']);
        $this->assertEquals(250, $offer['min_order_amount']);
        $this->assertFalse($offer['first_time_only']);
        $this->assertSame(now()->addDays(2)->setTime(23, 59, 0)->toIso8601String(), $offer['expires_at']);

        $body = $res->getContent();
        foreach (['order_SECRET123', '4242', '9191', 'Customer Two', '9800000002', 'total_usage_limit', 'per_user_usage_limit',
                  'is_active', 'promo_code_id', 'user_id', '"id"', 'created_at', 'starts_at', 'used_count'] as $needle) {
            $this->assertStringNotContainsString($needle, $body, "leaked: $needle");
        }
    }

    public function test_rate_limited_like_other_promo_endpoints(): void
    {
        $this->asCustomer();
        $this->getJson('/api/promo-codes/available?service=puja')->assertOk()->assertHeader('X-RateLimit-Limit', '30');
        $firstBlocked = null;
        for ($i = 2; $i <= 32; $i++) {
            if ($this->getJson('/api/promo-codes/available?service=puja')->status() === 429) {
                $firstBlocked = $i;
                break;
            }
        }
        // throttle:30,1 (shared with validate/remove/my-usage). The first test request is keyed before the
        // auth guard is warm, so the 429 lands at request 31 or 32 here.
        $this->assertNotNull($firstBlocked, 'never rate limited');
        $this->assertGreaterThan(30, $firstBlocked);
    }

    public function test_listing_creates_no_reservations_or_writes(): void
    {
        $this->promo('READONLY', ['total_usage_limit' => 5]);
        $before = [PromoCodeUsage::count(), PromoCode::max('updated_at')];
        $this->asCustomer()->getJson('/api/promo-codes/available?service=puja')->assertOk();
        $this->assertSame($before, [PromoCodeUsage::count(), PromoCode::max('updated_at')]);
    }

    // 19
    public function test_existing_validate_remove_and_my_usage_still_work(): void
    {
        $this->promo('PUJA20', ['discount_percentage' => 20]);
        $this->asCustomer()->postJson('/api/promo-codes/validate', ['code' => 'puja20', 'service_type' => 'puja', 'package_id' => 1])
            ->assertOk()->assertJsonPath('data.discount_amount', 200)->assertJsonPath('data.final_amount', 800);
        $this->assertSame(0, PromoCodeUsage::count(), 'validate still reserves nothing');

        $res = app(\App\Services\PromoCodeService::class)->reserve('PUJA20', 'puja', $this->customer->id, ['package_id' => 1]);
        $this->assertTrue($res['ok']);
        $this->assertSame([], $this->codes($this->asCustomer()->getJson('/api/promo-codes/available?service=puja')), 'own live reservation uses the per-user limit');

        $this->asCustomer()->postJson('/api/promo-codes/remove', ['usage_id' => $res['usage_id']])->assertOk()->assertJsonPath('released_count', 1);
        $this->assertSame(['PUJA20'], $this->codes($this->asCustomer()->getJson('/api/promo-codes/available?service=puja')));
        $this->asCustomer()->getJson('/api/promo-codes/my-usage')->assertOk()->assertJsonPath('data.total', 1)->assertJsonPath('data.data.0.status', 'RELEASED');
    }
}
