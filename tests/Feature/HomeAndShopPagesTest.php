<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Website home, shop, product and checkout pages. */
class HomeAndShopPagesTest extends TestCase
{
    // The default sort of the home page uses MySQL-only date arithmetic
    private const HOME = '/?sortBy=priceLowToHigh';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        self::schema();
        self::seedBasics();
        Http::preventStrayRequests();
    }

    public static function schema(): void
    {
        $pdo = DB::connection()->getPdo();
        $pdo->sqliteCreateFunction('FIND_IN_SET', fn ($n, $l) => in_array((string) $n, explode(',', (string) $l), true) ? 1 : 0);

        $text = [
            'systemflag' => 'name,value',
            'pages' => 'title,type,description',
            'astromall_products' => 'name,slug,features,description,productImage,other_images,productCategoryId,productSubCategoryId,amount,usd_amount,delivery_charge',
            'product_categories' => 'name,categoryImage,displayOrder',
            'product_sub_categories' => 'productCategoryId,name,categoryImage,displayOrder',
            'product_details' => 'astromallProductId,question,answer',
            'user_reviews' => 'userId,user_name,rating,review,astrologerId,astromallProductId',
            'banners' => 'bannerImage,fromDate,toDate,bannerTypeId',
            'banner_types' => 'name',
            'astrotalk_in_news' => 'newsDate,channel,link,bannerImage,description',
            'astrology_videos' => 'videoTitle,coverImage,youtubeLink,description',
            'liveastro' => 'astrologerId',
            'skills' => 'name',
            'languages' => 'languageName',
            'horosigns' => 'name,slug,image',
            'blogs' => 'title,slug,blogImage,description',
            'web_home_faqs' => 'title,description',
            'astrologers' => 'name,slug,userId,profileImage,primarySkill,allSkill,languageKnown,astrologerCategoryId,charge,videoCallRate,callStatus,chatStatus,last_seen_at,experienceInYears,isVerified',
            'astrologer_boosted_profiles' => 'astrologer_id,boosted_datetime',
            'astrologer_stories' => 'astrologerId,media,mediaType',
            'story_view_counts' => 'storyId,userId',
            'blockastrologer' => 'astrologerId,userId',
            'astrologer_categories' => 'name',
            'astrologer_types' => 'name',
            'countries' => 'phonecode,iso,name,nicename',
            'countries2' => 'phonecode,iso,name,nicename',
            'users' => 'name,email,contactNo,countryCode,profile,password,birthDate,birthPlace',
            'user_wallets' => 'userId,amount',
            'user_notifications' => 'userId,title,notification_type,chatRequestId,callRequestId',
            'user_device_details' => 'userId,fcmToken',
            'chatrequest' => 'userId,astrologerId,chatId,totalMin,chatStatus,chat_duration',
            'callrequest' => 'userId,astrologerId,channelName,totalMin,call_type,token,callStatus,call_duration,call_method',
            'intakeform' => 'userId,name,phoneNumber,birthDate,birthTime,birthPlace,latitude,longitude,timezone,occupation,topicOfConcern',
            'order_addresses' => 'userId,name,phoneNumber,flatNo,locality,landmark,city,state,country,pincode',
        ];
        // Models decide some of the table names
        $rename = [
            'horosigns' => (new \App\Models\Horosign())->getTable(),
            'pages' => (new \App\Models\Page())->getTable(),
            'astrotalk_in_news' => (new \App\Models\UserModel\AstrotalkInNews())->getTable(),
            'astrology_videos' => (new \App\Models\AstrologerModel\AstrologyVideo())->getTable(),
            'web_home_faqs' => (new \App\Models\WebHomeFaq())->getTable(),
        ];
        foreach ($text as $table => $columns) {
            Schema::create($rename[$table] ?? $table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach (explode(',', $columns) as $c) {
                    $t->text($c)->nullable();
                }
                $t->integer('isActive')->default(1);
                $t->integer('isDelete')->default(0);
                $t->timestamp('deleted_at')->nullable();
                $t->timestamps();
            });
        }
    }

    public static function seedBasics(): void
    {
        foreach (['AppName' => 'Astroremedys', 'professionTitle' => 'Astrologer', 'currencySymbol' => '₹', 'walletType' => 'Wallet', 'FirstFreeChat' => '1',
            'AdminLogo' => 'logo.png', 'defaultcalltime' => '300', 'AiAstrologer' => '1', 'PlayStore' => 'https://play.google.com/x', 'coinIcon' => 'c.png', 'WebLanguage' => 'en,hi,bn',
            'FreeKundali' => 'i.png', 'KundaliMatching' => 'i.png', 'TodayPanchang' => 'i.png', 'BlogIcon' => 'i.png', 'Astromall' => 'i.png',
            'DailyHoroscope' => 'i.png', 'PujaBookingIcon' => 'i.png', 'Gst' => '18',
            'firebaseappId' => 'x', 'firebasemeasurementId' => 'x', 'firebasemessagingSenderId' => 'x', 'firebasestorageBucket' => 'x', 'firebaseprojectId' => 'x',
            'firebaseauthDomain' => 'x', 'firebasedatabaseURL' => 'x', 'firebaseapiKey' => 'x', 'OneSignalAppId' => 'x', 'AppStore' => 'https://apple.com/x'] as $name => $value) {
            DB::table('systemflag')->insert(compact('name', 'value'));
        }
        DB::table('countries')->insert(['phonecode' => '91', 'iso' => 'IN', 'name' => 'INDIA', 'nicename' => 'India']);
        DB::table('product_categories')->insert([['id' => 6, 'name' => 'Bracelet'], ['id' => 32, 'name' => 'Gemstone']]);
        DB::table('product_sub_categories')->insert(['id' => 1, 'productCategoryId' => 32, 'name' => 'Ruby']);
    }

    private function product(array $data): int
    {
        static $n = 0;
        $n++;

        return DB::table('astromall_products')->insertGetId($data + [
            'name' => "Item $n", 'slug' => "item-$n", 'productCategoryId' => 6, 'amount' => '399',
            'productImage' => "public/storage/productImage/p$n.jpg", 'created_at' => now()->addSeconds($n),
        ]);
    }

    public function test_home_shows_real_products_and_calls_no_other_service(): void
    {
        $id = $this->product(['name' => 'Moon Bracelet', 'slug' => 'moon', 'amount' => '1299', 'productImage' => 'public/storage/productImage/moon.jpg']);

        $page = $this->get(self::HOME)->assertOk();

        $page->assertSee('Moon Bracelet')->assertSee('₹ 1,299')->assertSee('/public/storage/productImage/moon.jpg')
            ->assertSee('data-add="' . $id . '"', false)->assertSee('newui/site.css')->assertSee('id="arCart"', false);
        $this->assertStringStartsWith('<!DOCTYPE html>', ltrim($page->getContent()));
        // The old page showed these when the Panchang service failed
        $page->assertDontSee('Phalguna')->assertDontSee('PurvaBhadra')->assertDontSee('7:00:50');
        Http::assertNothingSent();
    }

    public function test_home_and_shop_do_not_empty_the_application_cache(): void
    {
        Cache::put('otp', '1234', 600);
        $this->product(['slug' => 'kept']);
        $this->get(self::HOME)->assertOk();
        $this->get('/products')->assertOk();
        $this->get('/product/kept')->assertOk();
        $this->assertSame('1234', Cache::get('otp'));
        Http::assertNothingSent();
    }

    public function test_panchang_sends_real_values_or_an_error_never_made_up_ones(): void
    {
        config(['services.jyotisham.api_key' => 'test']);
        $answer = ['status' => 500];
        Http::fake(function () use (&$answer) {
            return Http::response($answer);
        });
        $this->getJson('/today-panchang')->assertStatus(503)->assertJsonMissing(['tithi' => 'Dwitiya']);

        Cache::flush();
        $answer = ['status' => 200, 'response' => ['tithi' => ['name' => 'Panchami', 'end' => '2:32 PM'], 'advanced_details' => ['sun_rise' => '7:13:46 AM']]];
        $this->getJson('/today-panchang')->assertOk()
            ->assertJson(['tithi' => 'Panchami', 'tithi_end' => 'till 2:32 PM', 'sunrise' => '7:13:46 AM', 'moonset' => null]);
    }

    public function test_shop_filters_by_category_subcategory_and_search(): void
    {
        $this->product(['name' => 'Silver Band']);
        $this->product(['name' => 'Ruby Ring', 'productCategoryId' => 32, 'productSubCategoryId' => 1]);
        $this->product(['name' => 'Emerald 100% Pure', 'productCategoryId' => 32]);
        $this->product(['name' => 'Hidden Thing', 'isActive' => 0]);

        $this->get('/products?all=1')->assertOk()->assertSee('Silver Band')->assertSee('Ruby Ring')->assertDontSee('Hidden Thing');
        $this->get('/products?productCategoryId=32')->assertSee('Ruby Ring')->assertSee('Emerald')->assertDontSee('Silver Band');
        $this->get('/products?productCategoryId=32&subCategoryId=1')->assertSee('Ruby Ring')->assertDontSee('Emerald');
        $this->get('/products?s=band')->assertSee('Silver Band')->assertDontSee('Ruby Ring');
        $this->get('/products?s=zzz')->assertOk()->assertSee('No products found');
        $this->get('/products?s[]=x')->assertOk();
    }

    public function test_shop_pages_keep_the_chosen_category(): void
    {
        for ($i = 0; $i < 13; $i++) {
            $this->product([]);
        }
        $first = $this->get('/products?productCategoryId=6')->assertOk();
        $this->assertSame(12, substr_count($first->getContent(), 'class="ar-pcard"'));
        $first->assertSee('productCategoryId=6&amp;page=2', false);
        $second = $this->get('/products?productCategoryId=6&page=2')->assertOk();
        $this->assertSame(1, substr_count($second->getContent(), 'class="ar-pcard"'));
    }

    public function test_rating_is_shown_only_when_customers_gave_one(): void
    {
        $rated = $this->product(['slug' => 'rated']);
        $this->product(['slug' => 'plain']);
        DB::table('user_reviews')->insert([
            ['astromallProductId' => $rated, 'rating' => 4, 'review' => 'Nice', 'user_name' => 'Asha', 'isActive' => 1],
            ['astromallProductId' => $rated, 'rating' => 5, 'review' => 'Good', 'user_name' => 'Ravi', 'isActive' => 1],
            ['astromallProductId' => $rated, 'rating' => 1, 'review' => 'Removed', 'user_name' => 'X', 'isActive' => 0],
        ]);

        $page = $this->get('/products');
        $this->assertSame(1, substr_count($page->getContent(), 'class="ar-rate"'));
        $page->assertSee('4.5 <b>★</b>', false);
        $this->get('/product/rated')->assertOk()->assertSee('Asha')->assertDontSee('Removed');
    }

    public function test_product_page_shows_all_photos_and_cleans_the_description(): void
    {
        $this->product(['slug' => 'mala', 'description' => '<h3 onclick="bad()">Beads</h3><script>bad2()</script><p>108 beads</p>',
            'other_images' => json_encode([['url' => 'public/storage/a.jpg', 'type' => 'image'], ['url' => 'public/storage/b.mp4', 'type' => 'video']])]);

        $this->get('/product/mala')->assertOk()->assertSee('/public/storage/a.jpg')->assertDontSee('b.mp4')
            ->assertSee('<h3>Beads</h3>', false)->assertSee('108 beads')->assertDontSee('bad()')->assertDontSee('<script>bad2', false);
        $this->get('/product/not-there')->assertRedirect('404');
    }

    public function test_other_pages_have_the_same_header_menu_cart_and_footer(): void
    {
        foreach (['/contact' => null, '/blog' => 'front.getBlog', '/products' => 'front.getproducts'] as $url => $current) {
            $html = $this->get($url)->assertOk()->assertSee('class="ar-topbar"', false)->assertSee('id="arCart"', false)->assertDontSee('id="navbarNav"', false)->getContent();
            $this->assertSame(1, substr_count($html, 'newui/site.js'), $url);
            $this->assertSame(1, substr_count($html, 'class="ar-foot"'), $url);
            $this->assertSame(1, substr_count($html, 'All Rights Reserved'), $url);
            $this->assertSame($current ? 1 : 0, substr_count($html, 'aria-current="page">'), $url);
            if ($current) {
                $this->assertStringContainsString('href="' . route($current) . '" class="ar-now"', $html);
            }
        }
    }

    public function test_product_page_shows_the_old_price_only_when_the_admin_typed_a_higher_one(): void
    {
        $this->product(['slug' => 'plain', 'amount' => '399']);
        $this->get('/product/plain')->assertOk()->assertDontSee('% OFF')->assertDontSee('<del', false);

        Schema::table('astromall_products', fn (Blueprint $t) => $t->decimal('mrp', 10, 2)->nullable());
        DB::table('astromall_products')->update(['mrp' => 1000]);
        $this->product(['slug' => 'wrong', 'amount' => '399', 'mrp' => 300]);
        $this->get('/product/plain')->assertSee('₹ 1,000</del>', false)->assertSee('60% OFF');
        $this->get('/product/wrong')->assertOk()->assertDontSee('% OFF');
        $this->assertSame(1, substr_count($this->get('/products')->getContent(), '<del'));

        // The app gets the same old price, or null
        $app = collect($this->postJson('/api/getAstromallProduct')->assertOk()->json('recordList'))->pluck('old_price', 'slug');
        $this->assertEquals(1000, $app['plain']);
        $this->assertNull($app['wrong']);
    }

    public function test_product_page_never_shows_made_up_reviews_or_payment_options(): void
    {
        $this->product(['slug' => 'new']);
        $this->get('/product/new')->assertOk()->assertSee('No reviews yet')->assertDontSee('590')
            ->assertDontSee('Sample buyer')->assertDontSee('What buyers say')->assertDontSee('Cash on delivery')->assertDontSee('wa.me');

        DB::table('systemflag')->insert(['name' => 'Whatsapp', 'value' => 'https://wa.me/911234567890']);
        $this->get('/product/new')->assertSee('https://wa.me/911234567890?text=Hi', false);
    }

    public function test_benefits_and_first_lines_come_from_the_description(): void
    {
        $html = '<h1>Moon Bracelet</h1><p>Moon Bracelet<br>A beautiful bracelet that people wear for calm. It is made by hand.</p><h3>Key Benefits</h3>'
            . '<p>1. Peace &amp; Relaxation<br>Calm mind.</p><p>2. Cures diabetes</p><ul><li>💜 Believed to support <b>good sleep</b></li></ul><h3>Care</h3><ul><li>Keep it dry</li></ul>';
        $this->assertSame(['Peace & Relaxation', 'Good sleep'], \App\Services\ShopProductService::benefits($html));
        $this->assertSame('A beautiful bracelet that people wear for calm. It is made by hand.', \App\Services\ShopProductService::lead($html));
        $this->assertSame(['Keep it dry'], \App\Services\ShopProductService::care($html));
        $this->assertSame([], \App\Services\ShopProductService::benefits(null));

        $plain = '<p>Benefits:<br>• Helps balance energy.<br>• Positive Energy: Believed to help.</p><p>Suitable For: Home, Office</p><h3>How to Use:</h3><p>Wear it daily.</p><p>Note: Colours vary.</p>';
        $this->assertSame(['Helps balance energy', 'Positive Energy'], \App\Services\ShopProductService::benefits($plain));
        $this->assertSame(['Home, Office'], \App\Services\ShopProductService::whoIsItFor($plain));
        $this->assertSame(['Wear it daily.'], \App\Services\ShopProductService::howToUse($plain));
        $this->assertSame('', \App\Services\ShopProductService::lead('<p>This Yantra is used to cure a patient of any disease you have.</p>'));
    }

    public function test_product_page_has_no_sample_text_when_the_admin_wrote_nothing(): void
    {
        $this->product(['slug' => 'bare', 'amount' => '399', 'delivery_charge' => '45', 'description' => '<p>A simple mala.</p>']);
        $this->get('/product/bare')->assertOk()->assertSee('A simple mala.')->assertSee('Delivery ₹ 45')->assertDontSee('id="arChips"', false)
            ->assertDontSee('buri nazar')->assertDontSee('Who is it for?')->assertDontSee('<summary>Care', false)->assertDontSee('Fast delivery');
    }

    public function test_sub_categories_are_shown_only_inside_their_own_category(): void
    {
        $this->product(['name' => 'Silver Band', 'slug' => 'silver-band']);
        $gem = DB::table('product_categories')->insertGetId(['name' => 'Gemstone Test', 'isActive' => 1]);
        $other = DB::table('product_categories')->insertGetId(['name' => 'Bracelet Test', 'isActive' => 1]);
        DB::table('product_sub_categories')->insert(['name' => 'Blue Sapphire', 'productCategoryId' => $gem, 'isActive' => 1]);

        $this->get('/products?all=1')->assertOk()->assertSee('All Products')->assertSee('Silver Band')->assertDontSee('Blue Sapphire')->assertDontSee('id="arTabs"', false);
        // Without a choice: the first category that has sub categories and products, or everything when there is none
        $this->get('/products')->assertOk()->assertSee('All Products')->assertSee('Silver Band');
        $this->product(['name' => 'Sapphire Ring', 'slug' => 'sapphire-ring', 'productCategoryId' => $gem]);
        $this->get('/products')->assertOk()->assertSee('Blue Sapphire')->assertSee('Sapphire Ring')->assertDontSee('Silver Band')->assertDontSee('All Products');
        $this->get("/products?productCategoryId=$gem")->assertOk()->assertSee('Blue Sapphire')->assertSee('id="arTabs"', false);
        $this->get("/products?productCategoryId=$other")->assertOk()->assertDontSee('Blue Sapphire')->assertSee('id="arTabs"', false);
    }

    public function test_shop_has_a_search_button_and_a_banner_that_stays_on_top(): void
    {
        $this->product(['name' => 'Silver Band', 'slug' => 'silver-band']);
        $this->get('/products?s=silver')->assertOk()->assertSee('Silver Band')->assertSee('id="arStick"', false)
            ->assertSeeInOrder(['type="search" name="s" value="silver"', '<button type="submit"', 'Search</button>'], false);
    }

    public function test_shop_keeps_the_parts_that_are_replaced_when_a_category_is_chosen(): void
    {
        // site.js takes these parts from the new page and leaves the menu, banner and categories in place
        $this->product(['name' => 'Silver Band', 'slug' => 'silver-band']);
        foreach (['/products', '/products?productCategoryId=6', '/products?s=nothing-like-this'] as $url) {
            $this->get($url)->assertOk()->assertSeeInOrder(['class="ar-over"', 'class="ar-search"', 'name="s"', 'id="arCats"', 'class="ar-sub"', 'class="ar-list"'], false);
        }
    }

    public function test_style_and_script_addresses_change_with_the_file_content(): void
    {
        // The live server gives every file the same date, so a date cannot tell browsers that a file is new
        $page = $this->get('/products')->assertOk();
        foreach (['site.css', 'site.js'] as $file) {
            $page->assertSee("newui/$file?v=" . substr(md5_file(base_path("public/frontend/newui/$file")), 0, 10), false);
        }
    }

    public function test_quantity_can_be_chosen_only_when_orders_can_store_it(): void
    {
        $id = $this->product(['slug' => 'many', 'amount' => '100', 'delivery_charge' => '45']);
        DB::table('users')->insert(['id' => 1, 'name' => 'Asha', 'countryCode' => '+91']);
        (new \Symfony\Component\HttpFoundation\Session\Session())->set('token', \Tymon\JWTAuth\Facades\JWTAuth::fromUser(User::find(1)));

        $this->get('/product/many')->assertOk()->assertDontSee('data-q=', false);
        $this->get("/checkout/$id?qty=3")->assertSee('name="quantity" value="1"', false)->assertSee('value="145.00"', false);

        Schema::create('order_request', function (Blueprint $t) { $t->id(); $t->integer('quantity')->nullable(); });
        Cache::flush();
        $this->get('/product/many')->assertSee('data-q=', false);
        $this->get("/checkout/$id?qty=3")->assertSee('name="quantity" value="3"', false)->assertSeeInOrder(['value="300.00"', 'value="345.00"'], false);
        $this->get("/checkout/$id?qty=999")->assertSee('name="quantity" value="10"', false);
        $this->get("/checkout/$id?qty=-4")->assertSee('name="quantity" value="1"', false);
    }

    public function test_checkout_lists_only_the_customers_own_addresses(): void
    {
        $id = $this->product(['name' => 'Moon Bracelet', 'delivery_charge' => '45.00']);
        DB::table('users')->insert([['id' => 1, 'name' => 'Asha', 'countryCode' => '+91'], ['id' => 2, 'name' => 'Ravi', 'countryCode' => '+91']]);
        DB::table('order_addresses')->insert([['userId' => 1, 'name' => 'Asha Home', 'city' => 'Kolkata'], ['userId' => 2, 'name' => 'Ravi Home', 'city' => 'Delhi']]);

        $this->get("/checkout/$id")->assertRedirect();

        (new \Symfony\Component\HttpFoundation\Session\Session())->set('token', \Tymon\JWTAuth\Facades\JWTAuth::fromUser(User::find(1)));
        $this->get("/checkout/$id")->assertOk()->assertSee('Asha Home')->assertDontSee('Ravi Home')
            ->assertSee('Delivery charge')->assertSeeInOrder(['value="399.00"', 'value="444.00"'], false);
        Http::assertNothingSent();
    }

    protected function tearDown(): void
    {
        unset($_SESSION['_sf2_attributes']);
        parent::tearDown();
    }
}
