<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminPanelOnly;
use App\Models\AdminModel\User as AdminUser;
use App\Models\UserModel\User;
use Illuminate\Cache\RateLimiter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

/** Request limits, the login wall of the admin panel, and actions that belong to one astrologer. */
class SecurityLimitsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $tables = [
            'users' => 'name,email,password,contactNo,isDelete,deleted_at,country',
            'user_roles' => 'userId,roleId',
            'teammember' => 'userId,email,teamRoleId,isDelete',
            'astrologers' => 'userId,name,isDelete,deleted_at',
            'liveastro' => 'astrologerId,schedule_live_date,schedule_live_time',
            'pujas' => 'astrologerId,puja_title,created_by,isPujaEnded,actual_puja_endtime',
            'product_recommends' => 'productId,userId,astrologerId',
            'banner_types' => 'name',
            'systemflag' => 'name,value',
        ];
        foreach ($tables as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach (explode(',', $columns) as $c) {
                    $t->text($c)->nullable();
                }
                $t->integer('isActive')->default(1);
                $t->timestamps();
            });
        }
        $password = Hash::make('secret-pass');
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com', 'password' => $password],
            ['id' => 2, 'name' => 'Customer', 'email' => 'customer@example.com', 'password' => $password],
            ['id' => 3, 'name' => 'Staff', 'email' => 'staff@example.com', 'password' => $password],
            ['id' => 4, 'name' => 'Astro One', 'email' => 'one@example.com', 'password' => $password],
            ['id' => 5, 'name' => 'Astro Two', 'email' => 'two@example.com', 'password' => $password],
        ]);
        DB::table('user_roles')->insert([['userId' => 1, 'roleId' => 1], ['userId' => 2, 'roleId' => 3], ['userId' => 4, 'roleId' => 2]]);
        DB::table('teammember')->insert([
            ['userId' => 3, 'email' => 'staff@example.com', 'isDelete' => 0],
            ['userId' => 2, 'email' => 'someone-deleted@example.com', 'isDelete' => 0], // old row that points to a reused id
        ]);
        DB::table('astrologers')->insert([['id' => 41, 'userId' => 4, 'name' => 'One', 'isDelete' => 0], ['id' => 42, 'userId' => 5, 'name' => 'Two', 'isDelete' => 0]]);
        DB::table('pujas')->insert([['id' => 1, 'astrologerId' => 41, 'created_by' => 'astrologer'], ['id' => 2, 'astrologerId' => 42, 'created_by' => 'astrologer']]);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
    }

    private function token(int $userId): array
    {
        return ['Authorization' => 'Bearer ' . JWTAuth::fromUser(User::find($userId))];
    }

    public function test_no_admin_address_opens_without_login(): void
    {
        $open = [];
        foreach (Route::getRoutes() as $route) {
            if (!str_starts_with($route->uri(), 'admin')) {
                continue;
            }
            $middleware = (array) $route->middleware();
            $this->assertContains(AdminPanelOnly::class, $middleware, $route->uri());
            $request = \Illuminate\Http\Request::create('/' . preg_replace('/\{\w+\??\}/', '1', $route->uri()), $route->methods()[0]);
            $request->setRouteResolver(fn () => $route);
            $response = (new AdminPanelOnly())->handle($request, fn () => response('open', 200));
            if ($response->getStatusCode() === 200 && !in_array('cron.secret', $middleware, true)) {
                $open[] = $route->uri();
            }
        }
        sort($open);
        $this->assertSame([
            'admin', 'admin/ai-chat-list', 'admin/ai-chat-page', 'admin/ai-chatting-page', 'admin/ask-chatgpt', 'admin/ask-master',
            'admin/check-user-balance', 'admin/login', 'admin/login-page', 'admin/loginApi', 'admin/logout', 'admin/master-chat-page',
            'admin/no-permission', 'admin/privacy-policy', 'admin/store-ai-chat-history', 'admin/store-master-ai-chat-history', 'admin/tnc',
        ], array_values(array_unique($open)));
    }

    public function test_customer_list_download_needs_an_admin(): void
    {
        $this->get('/admin/exportcustomerCSV')->assertRedirect('/admin/login');
        $this->post('/admin/save-token', ['user_id' => 1, 'fcm_token' => 'x'])->assertRedirect('/admin/login');
        $this->postJson('/admin/save-token', ['user_id' => 1, 'fcm_token' => 'x'])->assertStatus(401);
        $this->actingAs(AdminUser::find(2), 'web')->get('/admin/exportcustomerCSV')->assertRedirect(route('no.permission'));
    }

    public function test_only_admins_and_current_team_members_are_staff(): void
    {
        $this->assertTrue(AdminPanelOnly::isStaff(1));
        $this->assertTrue(AdminPanelOnly::isStaff(3));
        $this->assertFalse(AdminPanelOnly::isStaff(2));
        $this->assertFalse(AdminPanelOnly::isStaff(4));
        DB::table('users')->where('id', 1)->update(['isDelete' => 1]);
        $this->assertFalse(AdminPanelOnly::isStaff(1));
    }

    public function test_a_customer_cannot_log_in_to_the_admin_panel(): void
    {
        $this->post('/admin/loginApi', ['email' => 'customer@example.com', 'password' => 'secret-pass'])->assertOk()->assertJsonStructure(['error']);
        $this->assertGuest('web');
    }

    public function test_admin_can_change_the_password_and_log_in_with_it(): void
    {
        DB::table('users')->where('id', 1)->update(['isDelete' => 0]);
        $change = fn ($old, $new) => $this->actingAs(AdminUser::find(1), 'web')->post('/admin/changePassword', ['old' => $old, 'new' => $new])->assertOk();
        $change('wrong', 'new-password')->assertJsonStructure(['error']);
        $change('secret-pass', 'short')->assertJsonStructure(['error']);
        $this->assertTrue(Hash::check('secret-pass', DB::table('users')->where('id', 1)->value('password')));
        $change('secret-pass', 'new-password')->assertJsonStructure(['success']);
        $this->assertGuest('web');
        $this->assertTrue(auth('web')->attempt(['email' => 'admin@example.com', 'password' => 'new-password', 'isDelete' => 0]));
    }

    public function test_admin_login_stops_after_five_tries_for_one_email(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/loginApi', ['email' => 'admin@example.com', 'password' => 'wrong'])->assertOk();
        }
        $this->post('/admin/loginApi', ['email' => 'ADMIN@example.com', 'password' => 'secret-pass'])->assertStatus(429)->assertJsonStructure(['message', 'error']);
        $this->post('/admin/loginApi', ['email' => 'staff@example.com', 'password' => 'wrong'])->assertOk();
    }

    public function test_general_api_limit_counts_accounts_separately_and_ignores_made_up_tokens(): void
    {
        for ($i = 0; $i < 300; $i++) {
            app(RateLimiter::class)->hit(md5('api' . 'api|ip:127.0.0.1'), 60);
        }
        $this->postJson('/api/getBannerType')->assertStatus(429)->assertJson(['status' => 429]);
        $this->postJson('/api/getBannerType', [], ['Authorization' => 'Bearer made.up.token'])->assertStatus(429);
        // On the server every request starts fresh; here the parsed made-up token would still be remembered
        $token = $this->token(2);
        $this->app['auth']->forgetGuards();
        JWTAuth::unsetToken();
        app('tymon.jwt')->unsetToken();
        $this->postJson('/api/getBannerType', [], $token)->assertOk();
    }

    public function test_website_keeps_working_when_the_cache_is_down(): void
    {
        $this->app->bind(RateLimiter::class, fn () => new class(app('cache')->store('array')) extends RateLimiter {
            public function tooManyAttempts($key, $maxAttempts)
            {
                throw new \RuntimeException('Connection refused');
            }
        });
        $this->postJson('/api/getBannerType')->assertOk();
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->postJson('/api/getBannerType')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_an_astrologer_can_only_delete_their_own_puja(): void
    {
        $this->postJson('/api/deleteAstrologerPuja', ['id' => 1, 'astrologerId' => 41])->assertStatus(401);
        $this->postJson('/api/deleteAstrologerPuja', ['id' => 1, 'astrologerId' => 41], $this->token(2))->assertStatus(401);
        $this->postJson('/api/deleteAstrologerPuja', ['id' => 1, 'astrologerId' => 41], $this->token(5));
        $this->assertDatabaseHas('pujas', ['id' => 1]);
        $this->postJson('/api/deleteAstrologerPuja', ['id' => 1, 'astrologerId' => 41], $this->token(4))->assertOk();
        $this->assertDatabaseMissing('pujas', ['id' => 1]);
    }

    public function test_an_astrologer_can_only_change_their_own_live_schedule(): void
    {
        $id = DB::table('liveastro')->insertGetId(['astrologerId' => 41, 'schedule_live_date' => '2027-01-01', 'schedule_live_time' => '10:00']);
        $this->post("/schedule/delete/$id")->assertStatus(401);
        $this->post("/schedule/delete/$id", [], $this->token(5))->assertJson(['status' => false]);
        $this->assertDatabaseHas('liveastro', ['id' => $id]);
        $this->post("/schedule/delete/$id", [], $this->token(4))->assertJson(['status' => true]);
        $this->assertDatabaseMissing('liveastro', ['id' => $id]);
    }

    public function test_ending_a_puja_needs_the_link_of_that_puja(): void
    {
        $this->post('/broadcast/endpuja', ['puja_id' => 1]);
        $this->assertNull(DB::table('pujas')->where('id', 1)->value('isPujaEnded'));
        // Another puja id in the form does not matter
        $this->post(URL::signedRoute('broadcast.endpuja', ['puja_id' => 1], null, false), ['puja_id' => 2])->assertOk();
        $this->assertEquals(1, DB::table('pujas')->where('id', 1)->value('isPujaEnded'));
        $this->assertNull(DB::table('pujas')->where('id', 2)->value('isPujaEnded'));
    }

    public function test_invoice_link_works_only_with_its_signature(): void
    {
        $this->get('/admin/order/invoice/7')->assertRedirect('/admin/login');
        $link = URL::signedRoute('order.invoice', ['id' => 7], null, false);
        $this->get(str_replace('/7?', '/8?', $link))->assertRedirect('/admin/login');
        $request = \Illuminate\Http\Request::create($link);
        $request->setRouteResolver(fn () => Route::getRoutes()->getByName('order.invoice'));
        $this->assertSame('open', (new AdminPanelOnly())->handle($request, fn () => response('open'))->getContent());
    }
}
