<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\API\User\CustomerHomeController;
use App\Models\AdminModel\Banner;
use App\Models\AdminModel\User as AdminUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The shop page banner is uploaded in Admin > Banner Management with the type "Website Shop". */
class WebsiteShopBannerTest extends TestCase
{
    private const BUILT_IN = 'Shop Genuine and';
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        config(['filesystems.r2_enabled' => false]);
        HomeAndShopPagesTest::schema();
        HomeAndShopPagesTest::seedBasics();
        Schema::table('banners', function (Blueprint $t) {
            $t->text('createdBy')->nullable();
            $t->text('modifiedBy')->nullable();
        });
        Schema::table('banner_types', fn (Blueprint $t) => $t->text('appId')->nullable());
        foreach (['user_roles' => 'userId,roleId', 'permissions' => 'name', 'role_has_permissions' => 'role_id,permission_id'] as $table => $columns) {
            Schema::dropIfExists($table);
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach (explode(',', $columns) as $c) {
                    $t->text($c)->nullable();
                }
                $t->timestamps();
            });
        }
        DB::table('users')->insert(['id' => 1, 'name' => 'Admin']);
        DB::table('user_roles')->insert(['userId' => 1, 'roleId' => 1]);
        foreach (['add', 'edit', 'status'] as $i => $name) {
            DB::table('permissions')->insert(['id' => $i + 1, 'name' => $name]);
            DB::table('role_has_permissions')->insert(['role_id' => 1, 'permission_id' => $i + 1]);
        }
        DB::table('banner_types')->insert([['name' => 'Astrologer'], ['name' => 'Astroshop']]);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)->actingAs(AdminUser::find(1), 'web');
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink(public_path(preg_replace('#^public/#', '', $file)));
        }
        parent::tearDown();
    }

    /** The admin top bar defines a constant, so the page itself can be drawn only once per test run */
    private function openAdminPage()
    {
        return app(BannerController::class)->getBanner(request());
    }

    private function upload(array $with = [])
    {
        $response = $this->post(route('addBannerApi'), $with + [
            'fromDate' => now()->toDateString(), 'toDate' => now()->addYear()->toDateString(),
            'bannerTypeId' => DB::table('banner_types')->where('name', Banner::WEBSITE_SHOP)->value('id'),
            'bannerImage' => UploadedFile::fake()->createWithContent('b.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')),
        ]);
        $this->files = DB::table('banners')->pluck('bannerImage')->filter()->all();
        return $response;
    }

    public function test_the_admin_page_offers_the_website_shop_type_once(): void
    {
        $this->assertContains(Banner::WEBSITE_SHOP, $this->openAdminPage()->getData()['bannerType']->pluck('name'));
        $this->openAdminPage();
        $this->assertSame(1, DB::table('banner_types')->where('name', Banner::WEBSITE_SHOP)->count());
    }

    public function test_an_uploaded_banner_shows_on_the_shop_page_until_it_is_switched_off(): void
    {
        $this->openAdminPage();
        $this->get('/products')->assertOk()->assertSee(self::BUILT_IN)->assertDontSee('/banners/banner_', false);

        $this->upload()->assertRedirect(route('banners'));
        $banner = DB::table('banners')->first();
        $this->assertNotEmpty($banner->bannerImage);
        $this->get('/products')->assertOk()->assertSee('src="/' . $banner->bannerImage . '"', false);

        $this->post(route('bannerStatusApi'), ['status_id' => $banner->id]);
        $this->get('/products')->assertOk()->assertDontSee($banner->bannerImage, false);
    }

    public function test_a_large_banner_is_saved_smaller(): void
    {
        $picture = imagecreatetruecolor(2000, 1000);
        for ($i = 0; $i < 4000; $i++) {
            imagefilledellipse($picture, random_int(0, 2000), random_int(0, 1000), 60, 60, random_int(0, 0xffffff));
        }
        ob_start();
        imagepng($picture);
        $png = ob_get_clean();
        $this->openAdminPage();
        $this->upload(['bannerImage' => UploadedFile::fake()->createWithContent('big.png', $png)]);
        $path = DB::table('banners')->value('bannerImage');
        $this->assertStringEndsWith('.webp', $path);
        $saved = public_path(preg_replace('#^public/#', '', $path));
        $this->assertSame([1600, 800], array_slice(getimagesize($saved), 0, 2));
        $this->assertLessThan(strlen($png), filesize($saved));
    }

    public function test_the_website_banner_does_not_appear_in_the_customer_app(): void
    {
        $this->openAdminPage();
        $this->upload();
        $this->upload(['bannerTypeId' => DB::table('banner_types')->where('name', 'Astroshop')->value('id')]);
        DB::enableQueryLog();
        try {
            app(CustomerHomeController::class)->getCustomerHome(request());
        } catch (\Throwable) {
            // only the banner query matters here; the other home sections need many more tables
        }
        $query = collect(DB::getQueryLog())->first(fn ($q) => str_contains($q['query'], 'banner_types'));
        $this->assertSame(['Astroshop'], collect(DB::select($query['query'], $query['bindings']))->pluck('bannerType')->all());
    }

    public function test_astroshop_banners_also_show_but_expired_and_other_types_do_not(): void
    {
        $this->openAdminPage();
        $this->upload(['fromDate' => '2020-01-01', 'toDate' => '2020-02-01']);
        $this->upload(['bannerTypeId' => DB::table('banner_types')->where('name', 'Astrologer')->value('id')]);
        $this->assertSame(2, DB::table('banners')->count());
        $this->get('/products')->assertOk()->assertDontSee('/banners/banner_', false)->assertSee(self::BUILT_IN);

        $this->upload(['bannerTypeId' => DB::table('banner_types')->where('name', 'Astroshop')->value('id')]);
        $this->get('/products')->assertOk()->assertSee(DB::table('banners')->orderByDesc('id')->value('bannerImage'), false);
    }

    public function test_a_wrong_file_is_refused_with_a_clear_message(): void
    {
        $this->openAdminPage();
        $this->upload();
        $before = DB::table('banners')->first();
        $this->post(route('editBannerApi'), ['filed_id' => $before->id, 'fromDate' => '2026-01-01', 'toDate' => '2030-01-01',
            'bannerTypeId' => $before->bannerTypeId, 'bannerImage' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertRedirect(route('banners'))->assertSessionHasErrors(['bannerImage' => 'The banner picture must be a JPG, PNG or WEBP file.']);
        $this->upload(['bannerImage' => UploadedFile::fake()->create('big.jpg', 6000, 'image/jpeg')])->assertSessionHasErrors(['bannerImage' => 'The banner picture must be smaller than 5 MB.']);
        $this->assertSame(1, DB::table('banners')->count());
        $this->assertSame($before->bannerImage, DB::table('banners')->value('bannerImage'));
    }
}
