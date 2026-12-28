<?php

namespace Tests\Feature;

use App\Models\AdminModel\User as AdminUser;
use App\Services\EarningsReportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The admin earning pages show every kind of income, also of astrologers and customers who were deleted. */
class AdminEarningPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        $tables = [
            'systemflag' => 'name,value',
            'pages' => 'title',
            'users' => 'name,email,contactNo,countryCode,country,profile,password,remember_token',
            'user_roles' => 'userId,roleId',
            'permissions' => 'name',
            'role_has_permissions' => 'role_id,permission_id',
            'teammember' => 'userId,teamRoleId',
            'adminpages' => 'pageName,pageGroup,icon,route,displayOrder',
            'rolepages' => 'teamRoleId,adminPageId',
            'astrologers' => 'name,userId,contactNo,profileImage',
            'user_wallets' => 'userId,amount',
            'withdrawrequest' => 'astrologerId,withdrawAmount,status',
            'order_request' => 'userId,astrologerId,orderType,payableAmount,totalPayable,totalMin',
            'admin_get_commissions' => 'commissionTypeId,amount,orderId',
            'consultation_bookings' => 'is_reiki,actual_duration,total_amount,astrologer_earning,commission_amount,settlement_status,session_end_time',
            'wallettransaction' => 'userId,transactionType,isCredit',
            'ai_reading_orders' => 'wallet_transaction_id,status',
        ];
        $tables[(new \App\Models\AstrologerModel\WithdrawRequest())->getTable()] = 'astrologerId,withdrawAmount,status';
        foreach ($tables as $name => $columns) {
            Schema::dropIfExists($name);
            Schema::create($name, function (Blueprint $t) use ($name, $columns) {
                $t->id();
                foreach (explode(',', $columns) as $c) {
                    $t->text($c)->nullable();
                }
                if ($name === 'consultation_bookings') {
                    $t->integer('user_id');
                    $t->integer('astrologer_id');
                }
                if ($name === 'wallettransaction') {
                    $t->decimal('amount', 12, 2);
                }
                $t->integer('isActive')->default(1);
                $t->integer('isDelete')->default(0);
                $t->timestamp('deleted_at')->nullable();
                $t->timestamps();
            });
        }
        foreach (['professionTitle' => 'Astrologer', 'AppName' => 'Astroremedys', 'AdminLogo' => 'logo.png', 'walletType' => 'Wallet', 'currencySymbol' => '₹', 'UsdtoInr' => '80', 'coinIcon' => ''] as $name => $value) {
            DB::table('systemflag')->insert(compact('name', 'value'));
        }
        DB::table('users')->insert([['id' => 1, 'name' => 'Admin', 'country' => 'India'], ['id' => 5, 'name' => 'Meera', 'country' => 'India'], ['id' => 38, 'name' => 'Rahul Login', 'country' => 'India']]);
        DB::table('user_roles')->insert(['userId' => 1, 'roleId' => 1]);
        DB::table('astrologers')->insert([['id' => 138, 'name' => 'Rahul Sharma', 'userId' => 38], ['id' => 139, 'name' => 'New Astrologer', 'userId' => 39]]);
        DB::table('user_wallets')->insert(['userId' => 38, 'amount' => 714]);

        $order = fn ($id, $user, $astrologer, $type, $total, $min = null, $price = null) => DB::table('order_request')->insert(['id' => $id, 'userId' => $user, 'astrologerId' => $astrologer,
            'orderType' => $type, 'totalPayable' => $total, 'payableAmount' => $price, 'totalMin' => $min, 'created_at' => "2026-12-10 10:00:0$id"]);
        $order(1, 5, 138, 'chat', '20', 2);
        $order(2, 77, 134, 'call', '100', 5);          // customer and astrologer deleted
        $order(3, 5, null, 'report', '51');
        $order(4, 5, null, 'aiChat', '40', 4);
        $order(5, 5, null, 'aiChat', '0', 1);          // free
        $order(6, 5, 138, 'chat', '0', 1);             // free, no commission
        $order(7, 5, 138, 'puja', '590', null, '500'); // 590 with GST
        foreach ([1 => 6, 2 => 30, 3 => 51, 7 => 100] as $orderId => $amount) {
            DB::table('admin_get_commissions')->insert(['orderId' => $orderId, 'amount' => $amount, 'commissionTypeId' => 1]);
        }
        $booking = ['user_id' => 5, 'astrologer_id' => 138, 'actual_duration' => 20, 'total_amount' => 590, 'astrologer_earning' => 350, 'commission_amount' => 150, 'settlement_status' => 'settled', 'session_end_time' => '2026-12-20 12:00:00'];
        DB::table('consultation_bookings')->insert([$booking + ['is_reiki' => 0], $booking + ['is_reiki' => 1],
            ['is_reiki' => 0, 'settlement_status' => 'pending', 'astrologer_earning' => null, 'commission_amount' => null] + $booking]);
        foreach ([['AI Palm Reading Order', 99, 0], ['AI Face Reading Order', 151, 0], ['Kundali PDF (51)', 51, 0], ['Kundli Matching PDF (116.82)', 116.82, 0],
            ['Remedies PDF: Vastu', 51, 0], ['Wallet Recharge', 1000, 1], ['AI Reading Refund', 99, 1], ['AI Palm Reading Order', 99, 0], ['pujaOrder', 590, 0]] as $i => [$type, $amount, $credit]) {
            DB::table('wallettransaction')->insert(['id' => $i + 1, 'userId' => 5, 'transactionType' => $type, 'amount' => $amount, 'isCredit' => $credit, 'created_at' => '2026-12-15 10:00:00']);
        }
        DB::table('ai_reading_orders')->insert([['wallet_transaction_id' => 1, 'status' => 'completed'], ['wallet_transaction_id' => 8, 'status' => 'failed']]);
    }

    private function admin(): self
    {
        return $this->actingAs(AdminUser::find(1), 'web');
    }

    /** The page without the admin menu around it: the menu defines a constant, so it can be drawn only once per process. */
    private function page(string $url): \Illuminate\Testing\TestResponse
    {
        if (!is_dir($dir = sys_get_temp_dir() . '/admin-earning-layout/layout')) {
            mkdir($dir, 0777, true);
        }
        file_put_contents($dir . '/side-menu.blade.php', "@yield('subcontent')@yield('script')");
        $this->app['view']->getFinder()->setPaths([dirname($dir), resource_path('views')]);
        $this->app['view']->getFinder()->flush();

        return $this->admin()->get($url)->assertOk();
    }

    public function test_every_income_is_counted_once_with_the_right_split(): void
    {
        $rows = EarningsReportService::adminRows(new Request())->get();
        $split = $rows->mapWithKeys(fn ($r) => [$r->orderType => [(float) $r->total, (float) $r->astrologer_earning, (float) $r->admin_earning]])->all();

        $this->assertCount(12, $rows);
        $this->assertEquals([
            'chat' => [20, 14, 6], 'call' => [100, 70, 30], 'report' => [51, 0, 51], 'puja' => [590, 400, 100],
            'consultation' => [590, 350, 150], 'reiki' => [590, 350, 150], 'aiChat' => [40, 0, 40],
            'palmReading' => [99, 0, 99], 'faceReading' => [151, 0, 151], 'kundliPdf' => [51, 0, 51],
            'matchingPdf' => [116.82, 0, 116.82], 'remediesPdf' => [51, 0, 51],
        ], $split);
    }

    public function test_dashboard_total_and_months_match_the_admin_earnings_page(): void
    {
        DB::table('consultation_bookings')->where('id', 1)->update(['session_end_time' => '2026-11-20 12:00:00']);
        $rows = EarningsReportService::adminRows(new Request())->get();

        $this->assertEqualsWithDelta($rows->sum('admin_earning'), EarningsReportService::adminTotal(), 0.001);
        $this->assertEqualsWithDelta(995.82, EarningsReportService::adminTotal(), 0.001);
        $this->assertEqualsWithDelta(['2026-11' => 150, '2026-12' => 845.82], EarningsReportService::adminByMonth('2026-01'), 0.001);
        $this->assertEqualsWithDelta(['2026-12' => 845.82], EarningsReportService::adminByMonth('2026-12'), 0.001);
    }

    public function test_admin_page_shows_deleted_accounts_and_filters(): void
    {
        $this->page('/admin/adminEarnings')->assertSee('Showing 1 to 12 of 12 entries')
            ->assertSee('Deleted astrologer')->assertSee('Deleted customer')->assertSee('Rahul Sharma')->assertSee('Meera')
            ->assertSee('₹350.00')->assertSee('Kundli Matching PDF')->assertDontSee('₹28,000.00');
        $this->page('/admin/adminEarnings?orderType=reiki')->assertSee('of 1 entries');
        $this->page('/admin/adminEarnings?from_date=2026-12-15&to_date=2026-12-15')->assertSee('of 5 entries');
        $this->page('/admin/adminEarnings?searchString=Rahul')->assertSee('of 4 entries');
    }

    public function test_csv_and_pdf_have_the_same_rows(): void
    {
        $file = $this->admin()->get('/admin/exportAdminEarningCSV')->assertOk()->baseResponse->getFile();
        $csv = file_get_contents($file->getPathname());
        @unlink($file->getPathname());
        $this->assertCount(13, explode("\n", trim($csv)));
        $this->assertStringContainsString('"Deleted customer","Deleted astrologer",Call', $csv);

        $this->admin();
        $html = view('pages.admin-earningsPdf', ['title' => 'x', 'date' => 'x', 'currency' => null,
            'earnings' => EarningsReportService::withLabels(EarningsReportService::adminRows(new Request())->get())])->render();
        $this->assertSame(13, substr_count($html, '<tr>'));
        $this->assertStringContainsString('Consultation', $html);
    }

    public function test_astrologer_page_includes_consultation_and_reiki(): void
    {
        $this->page(route('astrologerEarning'))->assertSee('of 1 entries')
            ->assertSee('Consultation')->assertSee('₹ 1,114.00')->assertSee('₹ 350.00')->assertSee('714.00');
        $this->page(route('astrologerEarning', ['astrologerId' => 139]))->assertSee('No Data Available');
        // The View button: 2 chats, 1 puja and 2 finished bookings
        $this->page(route('earning-report', ['id' => 138]))->assertSee('5 entries')->assertSee('consultation')->assertSee('Meera');
    }
}
