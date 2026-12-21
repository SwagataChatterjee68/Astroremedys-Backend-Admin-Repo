<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
 */
use App\Http\Controllers\Admin\AdsVideoController;
use App\Http\Controllers\Admin\AiReadingAdminController;
use App\Http\Controllers\Admin\AppFeedbackController;
use App\Http\Controllers\Admin\AstrologerCategoryController;
use App\Http\Controllers\Admin\AstrologerController;
use App\Http\Controllers\Admin\AstroMallController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\AppHomeSectionController;
use App\Http\Controllers\Admin\BlockAstrologerController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\CallHistoryReportController;
use App\Http\Controllers\Admin\ChatController;
use App\Http\Controllers\Admin\ChatHistoryReportController;
use App\Http\Controllers\Admin\AstrologerDocumentController;
use App\Http\Controllers\Admin\ColorSchemeController;
use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DailyHoroScopeController;
use App\Http\Controllers\Admin\DailyHoroscopeInsightController;
use App\Http\Controllers\Admin\DarkModeController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DefaultImageController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\EarningController;
use App\Http\Controllers\Admin\FCMController;
use App\Http\Controllers\Admin\GiftController;
use App\Http\Controllers\Admin\HelpSupportController;
use App\Http\Controllers\Admin\HororScopeSignController;
use App\Http\Controllers\Admin\HoroscopeController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\NewsController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OrderRequestController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PartnerWiseEarningController;
use App\Http\Controllers\Admin\PujaController;
use App\Http\Controllers\Admin\ConsultationBookingAdminController;
use App\Http\Controllers\Admin\PujaPackageController;
use App\Http\Controllers\Admin\RechargeController;
use App\Http\Controllers\Admin\ReportBlockController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReportRequestController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\ReikiServiceController;
use App\Http\Controllers\Admin\ReportPlanController;
use App\Http\Controllers\Admin\SystemFlagController;
use App\Http\Controllers\Admin\TeamRoleController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\KundaliReportController;
use App\Http\Controllers\Admin\PageManagementController;
use App\Http\Controllers\Admin\WithdrawlController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\StoryController;
use App\Http\Controllers\Admin\AstrologerTypeController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\ProfileBoostController;
use App\Http\Controllers\Admin\ReferralController;
use App\Http\Controllers\frontend\AiAstrologer\AiAstrologerController;
use App\Http\Controllers\frontend\AiAstrologer\AiAstroHistoryController;
use App\Http\Controllers\frontend\AiAstrologer\MasterAiChatBotController;
use App\Http\Controllers\ChatGPTController;
use App\Http\Controllers\Admin\DemoController;
use App\Http\Controllers\Admin\DataMonitorController;
use App\Http\Controllers\EmailTemplateController;
use App\Http\Controllers\Admin\AppDesignController;
use App\Http\Controllers\Admin\TrainingVideoController;
use App\Http\Controllers\Admin\UserReminderController;
use App\Http\Controllers\Admin\SendScheduledNotificationsController;
use App\Http\Controllers\Admin\AdminGetTDSCommissionController;

try {
    if (Schema::hasTable('systemflag')) {
        $professionTitle = DB::table('systemflag')
            ->where('name', 'professionTitle')
            ->value('value');
    } else {
        $professionTitle = null;
    }
} catch (\Throwable $e) {
    $professionTitle = null;
}

$professionTitle = strtolower($professionTitle ?: 'partner');

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
 */
 Route::get('/no-permission', function () {
    return view('pages.no-permission');
})->name('no.permission');


Route::get('give-permission', [DemoController::class, 'givePermission'])->name('give.permission')->middleware('permission:admin-create');
Route::get('add-admin', [DemoController::class, 'addAdmin'])->name('add.admin')->middleware('permission:admin-create');
Route::get('index-admin', [DemoController::class, 'indexAdmin'])->name('index.admin')->middleware('permission:admin-create');
Route::post('store-admin', [DemoController::class, 'storeAdmin'])->name('store.admin')->middleware('permission:admin-create');
Route::delete('delete-admin/{id}', [DemoController::class, 'deleteAdmin'])->name('delete.admin')->middleware('permission:admin-create');
Route::post('/update-permission/{roleId}', [DemoController::class, 'updatePermissions'])->name('updatePermissions')->middleware('permission:admin-create');

Route::get('/admin/sendnotifictionmyusers', [UserReminderController::class, 'sendNotificationMyUsers'])->middleware('cron.secret');
Route::get('dark-mode-switcher', [DarkModeController::class, 'switch'])->name('dark-mode-switcher');
Route::get('generate-daily-horscope', [HoroscopeController::class, 'generateDailyHorscope'])->middleware('cron.secret')->name('generate-daily-horscope');
Route::get('generate-weekly-horscope', [HoroscopeController::class, 'generateWeeklyHorscope'])->middleware('cron.secret')->name('generate-weekly-horscope');
Route::get('generate-monthly-horscope', [HoroscopeController::class, 'generateMonthlyHorscope'])->middleware('cron.secret')->name('generate-monthly-horscope');
Route::get('generate-yearly-horscope', [HoroscopeController::class, 'generateYearlyHorscope'])->middleware('cron.secret')->name('generate-yearly-horscope');
Route::get('CallChatDelete', [ChatController::class, 'CallChatDelete'])->middleware('cron.secret');

Route::get('/send-user-notifications', [SendScheduledNotificationsController::class, 'sendUserNotifications'])->middleware('cron.secret')->name('send-user-notifications');

Route::get('color-scheme-switcher/{color_scheme}', [ColorSchemeController::class, 'switch']
)->name('color-scheme-switcher');

Route::controller(AuthController::class)->group(function () {
    Route::get('login', 'loginView')->name('login.index');
    Route::post('login', 'login')->name('login')->middleware('throttle:10,1');
});



    Route::get('/admin/ads-videos', [AdsVideoController::class, 'getAdsVideo'])->name('adsVideos');
    Route::post('/admin/ads-videos/add', [AdsVideoController::class, 'addAdsVideoApi'])->name('addAdsVideoApi');
    Route::post('/admin/ads-videos/edit', [AdsVideoController::class, 'editAdsVideoApi'])->name('editAdsVideoApi');
    Route::post('/admin/ads-videos/status', [AdsVideoController::class, 'videoStatusApi'])->name('videoStatusApi');
    Route::post('/admin/ads-videos/delete', [AdsVideoController::class, 'deleteVideo'])->name('deleteVideo');

Route::get('get-session/{token}', [SessionController::class, 'storeSession'])->name('get-session');

//Controller

Route::get('skills', [SkillController::class, 'addSkill'])->name('skills');
Route::post('addSkillApi', [SkillController::class, 'addSkillApi'])->name('addSkillApi')->middleware('permission:add');
Route::get('skills', [SkillController::class, 'skill'])->name('skills');
Route::post('skillStatusApi', [SkillController::class, 'skillStatusApi'])->name('skillStatusApi')->middleware('permission:status');
Route::delete('skills', [SkillController::class, 'deleteSkill'])->name('deleteSkill')->middleware('permission:delete');
Route::delete('gifts', [GiftController::class, 'deleteGift'])->name('deleteGift')->middleware('permission:delete');
Route::post('skills', [SkillController::class, 'getGift'])->name('skills');
Route::get($professionTitle.'Categories', [AstrologerCategoryController::class, 'addAstrolgerCategory'])->name('astrologerCategories');
Route::post($professionTitle.'CategoryApi', [AstrologerCategoryController::class, 'addAstrolgerCategoryApi'])->name('addAstrolgerCategoryApi')->middleware('permission:add');
Route::delete('deleteUser', [CustomerController::class, 'deleteUser'])->name('deleteUser')->middleware('permission:delete');

//Edit

Route::post('editSkillApi', [SkillController::class, 'editSkillApi'])->name('editSkillApi')->middleware('permission:edit');
Route::post('editGiftApi', [GiftController::class, 'editGiftApi'])->name('editGiftApi')->middleware('permission:edit');
Route::post('editBannerApi', [BannerController::class, 'editBannerApi'])->name('editBannerApi')->middleware('permission:edit');
Route::post('editBlogApi', [BlogController::class, 'editBlogApi'])->name('editBlogApi')->middleware('permission:edit');
Route::post('editHororScopeSignApi', [HororScopeSignController::class, 'editHororScopeSignApi'])->name('editHororScopeSignApi')->middleware('permission:edit');
Route::post('edit'.$professionTitle.'CategoryApi', [AstrologerCategoryController::class, 'editAstrolgerCategoryApi'])->name('editAstrologerCategory')->middleware('permission:edit');
Route::post('editCouponApi', [CouponController::class, 'editCouponApi'])->name('editCouponApi')->middleware('permission:edit');
Route::post('editNotificationApi', [NotificationController::class, 'editNotificationApi'])->name('editNotificationApi')->middleware('permission:edit');
Route::post('editUserApi', [CustomerController::class, 'editUserApi'])->name('editUserApi')->middleware('permission:edit');
Route::post('editProductApi', [AstroMallController::class, 'editProductApi'])->name('editProductApi')->middleware('permission:edit');
Route::post('addBestSellingProducts', [AstroMallController::class, 'addBestSellingProducts'])->name('addBestSellingProducts')->middleware('permission:edit');
Route::post('removeBestSellingProduct', [AstroMallController::class, 'removeBestSellingProduct'])->name('removeBestSellingProduct')->middleware('permission:edit');
Route::post('editAstroMallApi', [AstroMallController::class, 'editAstroMallApi'])->name('editAstroMallApi')->middleware('permission:edit');
Route::post('editAdsVideoApi', [AdsVideoController::class, 'editAdsVideoApi'])->name('editAdsVideoApi')->middleware('permission:edit');
Route::post('editNewsApi', [NewsController::class, 'editNews'])->name('editNewsApi')->middleware('permission:edit');
Route::post('verified'.$professionTitle.'Api', [AstrologerController::class, 'verifiedAstrologerApi'])->name('verifiedAstrologerApi');
Route::post('skillStatusApi', [SkillController::class, 'skillStatusApi'])->name('skillStatusApi');
Route::post('giftStatusApi', [GiftController::class, 'giftStatusApi'])->name('giftStatusApi');
Route::post('couponStatusApi', [CouponController::class, 'couponStatusApi'])->name('couponStatusApi');
Route::post('bannerStatusApi', [BannerController::class, 'bannerStatusApi'])->name('bannerStatusApi')->middleware('permission:status');
Route::post('horoScopeStatusApi', [HororScopeSignController::class, 'horoScopeStatusApi'])->name('horoScopeStatusApi');
Route::post('notifcationStatusApi', [NotificationController::class, 'notifcationStatusApi'])->name('notifcationStatusApi')->middleware('permission:status');
Route::post('blogStatusApi', [BlogController::class, 'blogStatusApi'])->name('blogStatusApi')->middleware('permission:status');

Route::post('astroMallStatusApi', [AstroMallController::class, 'astroMallStatusApi'])->name('astroMallStatusApi');
Route::post('productStatusApi', [AstroMallController::class, 'productStatusApi'])->name('productStatusApi')->middleware('permission:status');
Route::post('videoStatusApi', [AdsVideoController::class, 'videoStatusApi'])->name('videoStatusApi')->middleware('permission:status');
Route::post('newsStatusApi', [NewsController::class, 'newsStatusApi'])->name('newsStatusApi')->middleware('permission:status');
Route::post('astrologyCategoryStatusApi', [AstrologerCategoryController::class, 'astrologyCategoryStatusApi'])->name('astrologyCategoryStatusApi')->middleware('permission:status');
Route::get('astrologerTypes', [AstrologerTypeController::class, 'astrologerTypeList'])->name('astrologerTypes');
Route::post('addAstrologerTypeApi', [AstrologerTypeController::class, 'addAstrologerTypeApi'])->name('addAstrologerTypeApi')->middleware('permission:add');
Route::post('editAstrologerTypeApi', [AstrologerTypeController::class, 'editAstrologerTypeApi'])->name('editAstrologerTypeApi')->middleware('permission:edit');
Route::post('astrologyTypeStatusApi', [AstrologerTypeController::class, 'astrologyTypeStatusApi'])->name('astrologyTypeStatusApi')->middleware('permission:status');
Route::post('addReviewfromAdmin', [ReportBlockController::class, 'addReviewfromAdmin'])->name('addReviewfromAdmin')->middleware('permission:add');

Route::get('gifts', [GiftController::class, 'addGift'])->name('gifts');
Route::post('addGiftApi', [GiftController::class, 'addGiftApi'])->name('addGiftApi')->middleware('permission:add');
Route::get('report', [ReportController::class, 'addReport'])->name('report');
Route::post('reportTypes', [ReportController::class, 'getReport'])->name('reportTypes');
Route::post('reportStatus', [ReportController::class, 'reportTypeStatusApi'])->name('reportStatusApi')->middleware('permission:status');
Route::get('reportTypes/{page}', [ReportController::class, 'setReportpage'])->name('setReportpage');
Route::post('editReport', [ReportController::class, 'editReportApi'])->name('editReportApi')->middleware('permission:edit');
Route::post('addReportApi', [ReportController::class, 'addReportApi'])->name('addReportApi')->middleware('permission:add');
Route::get('horoscopeSigns', [HororScopeSignController::class, 'addHororScopeSign'])->name('horoscopeSigns');
Route::post('addHororScopeSignApi', [HororScopeSignController::class, 'addHororScopeSignApi'])->name('addHororScopeSignApi')->middleware('permission:add');
Route::get('astroMall', [AstroMallController::class, 'addAstroMall'])->name('astroMall');
Route::post('addAstroMallApi', [AstroMallController::class, 'addAstroMallApi'])->name('addAstroMallApi')->middleware('permission:add');
Route::get('coupon-list', [CouponController::class, 'addCoupon'])->name('coupon-list');
Route::post('addCouponApi', [CouponController::class, 'addCouponApi'])->name('addCouponApi')->middleware('permission:add');
Route::post('addBannerApi', [BannerController::class, 'addBannerApi'])->name('addBannerApi')->middleware('permission:add');
Route::get('notifications', [NotificationController::class, 'addNotification'])->name('notifications');
Route::post('addNotificationApi', [NotificationController::class, 'addNotificationApi'])->name('addNotificationApi')->middleware('permission:add');
Route::get('blogs', [BlogController::class, 'addBlog'])->name('blogs');
Route::post('blogs', [BlogController::class, 'getBlog'])->name('blogs');
Route::post('addBlogApi', [BlogController::class, 'addBlogApi'])->name('addBlogApi')->middleware('permission:add');
Route::get('adsVideos', [AdsVideoController::class, 'addAdsVideo'])->name('adsVideos');
Route::post('addAdsVideoApi', [AdsVideoController::class, 'addAdsVideoApi'])->name('addAdsVideoApi');
Route::post('addNewsApi', [NewsController::class, 'addNewsApi'])->name('addNewsApi')->middleware('permission:add');
Route::post('addProductApi', [AstroMallController::class, 'addProductApi'])->name('addProductApi')->middleware('permission:add');
Route::post('addProductDetailApi', [AstroMallController::class, 'addProductDetailApi'])->name('addProductDetailApi')->middleware('permission:add');
Route::get('customers/add', [CustomerController::class, 'addUser'])->name('add-customer');
Route::get('dailyHoroscope/add', [DailyHoroScopeController::class, 'redirectAddDailyHoroscope'])->name('add-daily-horoscope')->middleware('permission:add');
Route::get('horoscope/add', [HoroscopeController::class, 'redirectAddHoroscope'])->name('add-horoscope');
Route::post('addUserApi', [CustomerController::class, 'addUserApi'])->name('addUserApi')->middleware('permission:add');
Route::post('dashboard', [DashboardController::class, 'getDashboard'])->name('getDashboard');
Route::get('tnc', [DashboardController::class, 'termscond'])->name('termscond');
Route::get('privacy-policy', [DashboardController::class, 'privacyPolicy'])->name('privacyPolicy');
Route::get('commissions', [CommissionController::class, 'addCommission'])->name('commissions');
Route::post('addCommissionApi', [CommissionController::class, 'addCommissionApi'])->name('addCommissionApi')->middleware('permission:add');
Route::delete('deleteCommission', [CommissionController::class, 'deleteCommission'])->name('deleteCommission');


// Route::group(['middleware'=>'web'],function(){
Route::group(['middleware' => ['web']], function () use($professionTitle) {
    // Route::get('dashboard', [DashboardController::class, 'getDashboard'])->name('dashboard');
//

    Route::get('logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('editProfileApi', [AuthController::class, 'editProfileApi'])->name('editProfileApi')->middleware('permission:edit');
    Route::get('editProfile', [AuthController::class, 'editProfile'])->name('editProfile');
    Route::post('changePassword', [AuthController::class, 'changePassword'])->name('changePassword');
    Route::controller(PageController::class)->group(function () use($professionTitle) {
        Route::get('dashboard', [DashboardController::class, 'getDashboard'])->name('dashboard');
        Route::get('dashboard-overview-2-page', 'dashboardOverview2')->name('dashboard-overview-2');
        Route::get('dashboard-overview-3-page', 'dashboardOverview3')->name('dashboard-overview-3');
        Route::get('dashboard-overview-4-page', 'dashboardOverview4')->name('dashboard-overview-4');
        Route::get('categories-page', 'categories')->name('categories');
        Route::get('add-product', 'addProduct')->name('add-product');
        Route::get('product-list-page', 'productList')->name('product-list');
        Route::get('product-grid-page', 'productGrid')->name('product-grid');
        Route::get('transaction-list-page', 'transactionList')->name('transaction-list');
        Route::get('transaction-detail-page', 'transactionDetail')->name('transaction-detail');
        Route::get('seller-list-page', 'sellerList')->name('seller-list');
        Route::get('seller-detail-page', 'sellerDetail')->name('seller-detail');
        Route::get('reviews-page', 'reviews')->name('reviews');
        Route::get('inbox-page', 'inbox')->name('inbox');
        Route::get('file-manager-page', 'fileManager')->name('file-manager');
        Route::get('point-of-sale-page', 'pointOfSale')->name('point-of-sale');
        Route::get('chat-page', 'chat')->name('chat');
        Route::get('post-page', 'post')->name('post');
        Route::get('calendar-page', 'calendar')->name('calendar');
        Route::get('crud-data-list-page', 'crudDataList')->name('crud-data-list');
        Route::get('crud-form-page', 'crudForm')->name('crud-form');
        Route::get('users-layout-1-page', 'usersLayout1')->name('users-layout-1');
        Route::get('users-layout-2-page', 'usersLayout2')->name('users-layout-2');
        Route::get('users-layout-3-page', 'usersLayout3')->name('users-layout-3');
        Route::get('profile-overview-1-page', 'profileOverview1')->name('profile-overview-1');
        Route::get('profile-overview-2-page', 'profileOverview2')->name('profile-overview-2');
        Route::get('profile-overview-3-page', 'profileOverview3')->name('profile-overview-3');
        Route::get('wizard-layout-1-page', 'wizardLayout1')->name('wizard-layout-1');
        Route::get('wizard-layout-2-page', 'wizardLayout2')->name('wizard-layout-2');
        Route::get('wizard-layout-3-page', 'wizardLayout3')->name('wizard-layout-3');
        Route::get('blog-layout-1-page', 'blogLayout1')->name('blog-layout-1');
        Route::get('blog-layout-2-page', 'blogLayout2')->name('blog-layout-2');
        Route::get('blog-layout-3-page', 'blogLayout3')->name('blog-layout-3');
        Route::get('pricing-layout-1-page', 'pricingLayout1')->name('pricing-layout-1');
        Route::get('pricing-layout-2-page', 'pricingLayout2')->name('pricing-layout-2');
        Route::get('invoice-layout-1-page', 'invoiceLayout1')->name('invoice-layout-1');
        Route::get('invoice-layout-2-page', 'invoiceLayout2')->name('invoice-layout-2');
        Route::get('faq-layout-1-page', 'faqLayout1')->name('faq-layout-1');
        Route::get('faq-layout-2-page', 'faqLayout2')->name('faq-layout-2');
        Route::get('faq-layout-3-page', 'faqLayout3')->name('faq-layout-3');
        Route::get('login-page', 'loginAdmin')->name('loginAdmin');
        Route::get('/', 'loginAdmin')->name('loginAdmin');
        Route::get('register-page', 'register')->name('register');
        Route::get('error-page-page', 'errorPage')->name('error-page');
        Route::get('update-profile-page', 'updateProfile')->name('update-profile');
        Route::get('change-password-page', 'changePassword')->name('change-password');
        Route::get('regular-table-page', 'regularTable')->name('regular-table');
        Route::get('tabulator-page', 'tabulator')->name('tabulator');
        Route::get('modal-page', 'modal')->name('modal');
        Route::get('slide-over-page', 'slideOver')->name('slide-over');
        Route::get('notification-page', 'notification')->name('notification');
        Route::get('tab-page', 'tab')->name('tab');
        Route::get('accordion-page', 'accordion')->name('accordion');
        Route::get('button-page', 'button')->name('button');
        Route::get('alert-page', 'alert')->name('alert');
        Route::get('progress-bar-page', 'progressBar')->name('progress-bar');
        Route::get('tooltip-page', 'tooltip')->name('tooltip');
        Route::get('dropdown-page', 'dropdown')->name('dropdown');
        Route::get('typography-page', 'typography')->name('typography');
        Route::get('icon-page', 'icon')->name('icon');
        Route::get('loading-icon-page', 'loadingIcon')->name('loading-icon');
        Route::get('regular-form-page', 'regularForm')->name('regular-form');
        Route::get('datepicker-page', 'datepicker')->name('datepicker');
        Route::get('tom-select-page', 'tomSelect')->name('tom-select');
        Route::get('file-upload-page', 'fileUpload')->name('file-upload');
        Route::get('wysiwyg-editor-classic', 'wysiwygEditorClassic')->name('wysiwyg-editor-classic');
        Route::get('wysiwyg-editor-inline', 'wysiwygEditorInline')->name('wysiwyg-editor-inline');
        Route::get('wysiwyg-editor-balloon', 'wysiwygEditorBalloon')->name('wysiwyg-editor-balloon');
        Route::get('wysiwyg-editor-balloon-block', 'wysiwygEditorBalloonBlock')->name('wysiwyg-editor-balloon-block');
        Route::get('wysiwyg-editor-document', 'wysiwygEditorDocument')->name('wysiwyg-editor-document');
        Route::get('validation-page', 'validation')->name('validation');
        Route::get('chart-page', 'chart')->name('chart');
        Route::get('slider-page', 'slider')->name('slider');
        Route::get('image-zoom-page', 'imageZoom')->name('image-zoom');
        Route::get('add-customer', 'addCustomer')->name('add-customer');
        Route::get('customer-detail', 'customerDetail')->name('customer-detail');
        Route::get($professionTitle.'s', 'astrologerList')->name('astrologers');

        Route::get($professionTitle.'s', 'astrologerDetail')->name('astrologer-detail');
        Route::get('add-'.$professionTitle, 'addAstrologer')->name('add-astrologer');
        Route::get('skills', 'skillList')->name('skills');
        Route::get('add-skill', 'addSkill')->name('add-skill');
        Route::get('gifts', 'giftList')->name('gifts');
        Route::get('commissions', 'commissionList')->name('commissions');
        Route::get($professionTitle.'Categories', 'astrologerCategoryList')->name('astrologerCategories');
        Route::get('horoscopeSigns', 'hororScopeSignList')->name('horoscopeSigns');
        Route::get('coupon-list', 'couponList')->name('coupon-list');
        Route::get('banners', 'bannerList')->name('banners');
        Route::get('report', 'report')->name('report');
        Route::get('notifications', 'notificationList')->name('notifications');
        Route::get('user-notification-list', 'userNotificationList')->name('user-notification-list');
        Route::get('permission', 'permission')->name('permission');
        Route::get('commission-type', 'commissionType')->name('commission-type');
        Route::get('help-support', 'helpSupport')->name('help-support');
        Route::get('help-support-queston-answer', 'helpSupportQuestonAnswer')->name('help-support-queston-answer');
        Route::get('setting', 'systemFlag')->name('setting');
        Route::get('blogs', 'blogList')->name('blogs');
        Route::get('helpSupport', 'helpSupport')->name('helpSupport');
        Route::get('add-blog', 'addBlog')->name('add-blog');
        Route::get('blog-detail', 'blogDetail')->name('blog-detail');
        Route::get('astroMall', 'astromall')->name('astroMall');
        Route::get('adsVideos', 'adsVideo')->name('adsVideos');
        Route::get('tickets', 'ticket')->name('tickets');
        Route::get('edit-blog', 'editBlog')->name('edit-blog');
        Route::get('products', 'product')->name('products');
        Route::get('edit-customer', 'editCustomer')->name('edit-customer');
        Route::get('edit-product', 'editProduct')->name('edit-product');
        Route::get('callHistory', 'callHistory')->name('callHistory');
        Route::get('chat', 'chat')->name('chat');
        Route::get('reportBlock', 'reportBlock')->name('reportBlock');
        Route::get('product-detail', 'productDetail')->name('product-detail');
        Route::get('dailyHoroscope', 'dailyHoroscope')->name('dailyHoroscope');
        Route::get('withdrawalRequests', 'withdrawlRequest')->name('withdrawalRequests');
        //Get data Controller
        Route::get('skills', [SkillController::class, 'getSkill'])->name('skills');
        
        // Reiki Services
        Route::get('reikiServices', [ReikiServiceController::class, 'getReikiServices'])->name('reikiServices');
        Route::post('addReikiService', [ReikiServiceController::class, 'addReikiService'])->name('addReikiService');
        Route::post('editReikiService', [ReikiServiceController::class, 'editReikiService'])->name('editReikiService');
        Route::post('reikiServiceStatus', [ReikiServiceController::class, 'reikiServiceStatus'])->name('reikiServiceStatus');
        Route::post('deleteReikiService', [ReikiServiceController::class, 'deleteReikiService'])->name('deleteReikiService');

        // Report Plans
        Route::get('report-plans', [ReportPlanController::class, 'index'])->name('report-plans-list');
        Route::post('add-report-plan', [ReportPlanController::class, 'store'])->name('addReportPlan');
        Route::post('edit-report-plan', [ReportPlanController::class, 'update'])->name('editReportPlan');
        Route::post('report-plan-status', [ReportPlanController::class, 'status'])->name('reportPlanStatus');
        Route::post('delete-report-plan', [ReportPlanController::class, 'destroy'])->name('deleteReportPlan');
        Route::get($professionTitle.'Review', [ReportBlockController::class, 'getReportBlock'])->name('astrologerReview');
        Route::get('block'.$professionTitle, [BlockAstrologerController::class, 'getBlockAstrologer'])->name('blockAstrologer');
        Route::post('block'.$professionTitle, [BlockAstrologerController::class, 'getBlockAstrologer'])->name('blockAstrologer');
        Route::get('gifts', [GiftController::class, 'getGift'])->name('gifts');
        Route::post('gifts', [GiftController::class, 'getGift'])->name('gifts');
        Route::get('tickets', [TicketController::class, 'getTicket'])->name('tickets');
		Route::get('astrologer-tickets', [TicketController::class, 'getAstrologerTicket'])->name('astrologerTickets');

        Route::get('horoscopeSigns', [HororScopeSignController::class, 'getHororScopeSign'])->name('horoscopeSigns');
        Route::get('productCategories', [AstroMallController::class, 'getastroMall'])->name('productCategories');
        Route::post('productCategories', [AstroMallController::class, 'getastroMall'])->name('productCategories');
        
        Route::get('productSubCategories', [\App\Http\Controllers\Admin\ProductSubCategoryController::class, 'index'])->name('productSubCategories');
        Route::post('productSubCategories', [\App\Http\Controllers\Admin\ProductSubCategoryController::class, 'index'])->name('productSubCategories');
        Route::post('addProductSubCategoryApi', [\App\Http\Controllers\Admin\ProductSubCategoryController::class, 'store'])->name('addProductSubCategoryApi')->middleware('permission:add');
        Route::post('editProductSubCategoryApi', [\App\Http\Controllers\Admin\ProductSubCategoryController::class, 'update'])->name('editProductSubCategoryApi')->middleware('permission:edit');
        Route::post('productSubCategoryStatusApi', [\App\Http\Controllers\Admin\ProductSubCategoryController::class, 'status'])->name('productSubCategoryStatusApi')->middleware('permission:status');

        Route::get('coupon-list', [CouponController::class, 'getCoupon'])->name('coupon-list');
        Route::get('products', [AstroMallController::class, 'getProduct'])->name('products');
        Route::post('products', [AstroMallController::class, 'getProduct'])->name('products');
        Route::get('best-selling-products', [AstroMallController::class, 'bestSellingProducts'])->name('best-selling-products');
        Route::post('best-selling-products', [AstroMallController::class, 'bestSellingProducts'])->name('best-selling-products');
        Route::get('banners', [BannerController::class, 'getBanner'])->name('banners');
        Route::get('app-home-sections', [AppHomeSectionController::class, 'index'])->name('app-home-sections');
        Route::post('addAppHomeSectionApi', [AppHomeSectionController::class, 'store'])->name('addAppHomeSectionApi');
        Route::post('editAppHomeSectionApi/{id}', [AppHomeSectionController::class, 'update'])->name('editAppHomeSectionApi');
        Route::post('deleteAppHomeSectionApi', [AppHomeSectionController::class, 'destroy'])->name('deleteAppHomeSectionApi');
        Route::post('appHomeSectionStatusApi', [AppHomeSectionController::class, 'status'])->name('appHomeSectionStatusApi');
        Route::get('notifications', [NotificationController::class, 'getNotification'])->name('notifications');
        Route::get('blogs', [BlogController::class, 'getBlog'])->name('blogs');

        Route::get('pages', [PageManagementController::class, 'getPage'])->name('pages');
        Route::post('pageStatusApi', [PageManagementController::class, 'pageStatusApi'])->name('pageStatusApi')->middleware('permission:status');
        Route::delete('deletepage', [PageManagementController::class, 'deletePage'])->name('deletepage')->middleware('permission:delete');
        Route::post('editpageApi', [PageManagementController::class, 'editPageApi'])->name('editpageApi')->middleware('permission:edit');
        Route::post('addpageApi', [PageManagementController::class, 'addPageApi'])->name('addpageApi')->middleware('permission:add');
        Route::get('editpage/{id}', [PageManagementController::class, 'editPage'])->name('editpage');

        Route::get('reportTypes', [ReportController::class, 'getReport'])->name('reportTypes');
        
        // Report Products
        Route::get('report-products', [App\Http\Controllers\Admin\ReportProductController::class, 'index'])->name('report-products-list');
        Route::get('report-products/add', [App\Http\Controllers\Admin\ReportProductController::class, 'edit'])->name('add-report-product');
        Route::post('report-products/store', [App\Http\Controllers\Admin\ReportProductController::class, 'store'])->name('store-report-product');
        Route::get('report-products/edit/{id}', [App\Http\Controllers\Admin\ReportProductController::class, 'edit'])->name('edit-report-product');
        Route::post('report-products/update/{id}', [App\Http\Controllers\Admin\ReportProductController::class, 'update'])->name('update-report-product');
        Route::post('report-products/status', [App\Http\Controllers\Admin\ReportProductController::class, 'status'])->name('report-product-status');
        Route::post('report-products/delete', [App\Http\Controllers\Admin\ReportProductController::class, 'destroy'])->name('delete-report-product');
        Route::post('report-products/delete-pdf', [App\Http\Controllers\Admin\ReportProductController::class, 'deletePdf'])->name('delete-report-product-pdf');
        Route::get('adsVideos', [AdsVideoController::class, 'getAdsVideo'])->name('adsVideos');
        Route::get('astroguruNews', [NewsController::class, 'getNews'])->name('astroguruNews');
        Route::get($professionTitle.'s', [AstrologerController::class, 'getAstrologer'])->name('astrologers');
        Route::get('pending-requests', [AstrologerController::class, 'getAstrologerPendingRequest'])->name('pending-requests');
          Route::post('pending-requests', [AstrologerController::class, 'getAstrologerPendingRequest'])->name('pending-requests');
        Route::get('print'.$professionTitle.'list', [AstrologerController::class, 'printAstrologer'])->name('printastrologerlist');
        Route::get('export'.$professionTitle.'CSV', [AstrologerController::class, 'exportAstrologer'])->name('exportAstrologerCSV');
        Route::post($professionTitle.'s', [AstrologerController::class, 'getAstrologer'])->name('astrologers');
        Route::get('products/add', [AstroMallController::class, 'getastroMallCategory'])->name('add-product');
        Route::get('customers', [CustomerController::class, 'getUser'])->name('customers');
        Route::post('customers', [CustomerController::class, 'getUser'])->name('customers');
        Route::get('printcustomerlist', [CustomerController::class, 'printCustomerList'])->name('printcustomerlist');
        Route::get('exportcustomerCSV', [CustomerController::class, 'exportCustomerCSV'])->name('exportcustomerCSV');
        Route::get('commissions', [CommissionController::class, 'getCommission'])->name('commissions');
        Route::get('coupon-list/{page}', [CouponController::class, 'setCouponPage'])->name('setCouponPage');
        Route::get('customers/{id}', [CustomerController::class, 'getUserDetailApi'])->name('customer-detail');
        Route::get($professionTitle.'s/{id}', [AstrologerController::class, 'astrologerDetailApi'])->name('astrologer-detail');
        Route::get($professionTitle.'-list/'.$professionTitle.'-detail/{id}', [AstrologerController::class, 'astrologerDetailApi'])->name('astrologer-detail');
        Route::get('customers/edit/{id}', [CustomerController::class, 'editUser'])->name('edit-customer');
        Route::get('products/edit/{id}', [AstroMallController::class, 'editProduct'])->name('edit-product');
        Route::get('blogs/{id}', [BlogController::class, 'getBlogById'])->name('getBlogById');
        Route::get('products/{id}', [AstroMallController::class, 'getCategoryById'])->name('getCategoryById');
        Route::get('editBlog/{id}', [BlogController::class, 'editBlog'])->name('editBlog');
        Route::get($professionTitle.'Categories', [AstrologerCategoryController::class, 'getAstrolgerCategory'])->name('astrologerCategories');
        Route::get('withdrawalRequests', [WithdrawlController::class, 'getWithDrawlRequest'])->name('withdrawalRequests');
        Route::post('withdrawalRequests', [WithdrawlController::class, 'getWithDrawlRequest'])->name('withdrawalRequests');
        Route::get('/download-tds-report', [WithdrawlController::class, 'downloadTDSReportCSV'])->name('downloadTDSReport');
        Route::get('/download-tds-report-pdf', [WithdrawlController::class, 'downloadTDSReportPDF'])->name('downloadTDSReportPDF');

        // Route::post('/download-table-pdf', [App\Http\Controllers\Admin\GlobalReportController::class, 'downloadPDF'])->name('download.table.pdf');

        Route::get('/wallet-history-csv', [WithdrawlController::class, 'downloadwallethistoryCSV'])->name('downloadwallethistorycsv');
        Route::get('/wallet-history-pdf', [WithdrawlController::class, 'downloadwallethistoryPDF'])->name('downloadwallethistorypdf');




        Route::get('withdrawalMethods', [WithdrawlController::class, 'getwithdrawalMethods'])->name('withdrawalMethods');
        Route::post('editwithdrawApi', [WithdrawlController::class, 'editwithdrawApi'])->name('editwithdrawApi');
        Route::post('withdrawStatusApi', [WithdrawlController::class, 'withdrawStatusApi'])->name('withdrawStatusApi');

        Route::get('walletHistory', [WithdrawlController::class, 'getWalletHistory'])->name('walletHistory');
        Route::post('walletHistory', [WithdrawlController::class, 'getWalletHistory'])->name('walletHistory');

        Route::post('releaseAmount', [WithdrawlController::class, 'releaseAmount'])->name('releaseAmount');
        Route::post('cancelWithdrawAmount', [WithdrawlController::class, 'cancelWithdrawAmount'])->name('cancelWithdrawAmount');
        Route::get('commissions/{page}', [CommissionController::class, 'setCommissionPage'])->name('setCommissionPage');
        Route::post('editCommissionApi', [CommissionController::class, 'editCommissionApi'])->name('editCommissionApi')->middleware('permission:edit');
        Route::get('setting', [SystemFlagController::class, 'getSystemFlag'])->name('setting');
        Route::post('editSystemFlag', [SystemFlagController::class, 'editSystemFlag'])->name('editSystemFlag')->middleware('permission:system-flag');
        Route::post('sendNotification', [NotificationController::class, 'sendNotification'])->name('sendNotification');
        Route::get('editNotification/{id}', [NotificationController::class, 'redirectEditNotification'])->name('redirectEditNotification');
        Route::get('callHistory', [CallHistoryReportController::class, 'getCallHistory'])->name('callHistory');
        Route::post('callHistory', [CallHistoryReportController::class, 'getCallHistory'])->name('callHistory');

        Route::get('kundaliearning', [KundaliReportController::class, 'getKundaliEarnings'])->name('kundaliearning');
        Route::post('kundaliearning', [KundaliReportController::class, 'getKundaliEarnings'])->name('kundaliearning');
        Route::get('reportrequest', [ReportRequestController::class, 'getReportRequest'])->name('reportrequest');
        Route::post('reportrequest', [ReportRequestController::class, 'getReportRequest'])->name('reportrequest');
        Route::delete('delete-report-request', [ReportRequestController::class, 'deleteReportRequest'])->name('deleteReportRequest');
        Route::post('delete-report-request', [ReportRequestController::class, 'deleteReportRequest'])->name('deleteReportRequest.post');
        Route::get('printPdf', [CallHistoryReportController::class, 'printPdf'])->name('printPdf');
        Route::get('export-csv', [CallHistoryReportController::class, 'exportCSV'])->name('exportCSV');
        Route::get('export-report-csv', [ReportRequestController::class, 'exportCSV'])->name('exportReportCSV');
        Route::get('export-chat-csv', [ChatHistoryReportController::class, 'exportChatCSV'])->name('exportChatCSV');
        Route::get('export-earning-csv', [PartnerWiseEarningController::class, 'exportPartnerWiseCSV'])->name('exportPartnerWiseCSV');
        Route::get('export-'.$professionTitle.'-earning-csv', [EarningController::class, 'exportAstrologerEarningCSV'])->name('exportAstrologerEarningCSV');
        Route::get('export-orderrequest', [OrderRequestController::class, 'exportOrderRequestCSV'])->name('exportOrderRequestCSV');
        Route::get('chatHistory', [ChatHistoryReportController::class, 'getChatHistory'])->name('chatHistory');
        Route::post('chatHistory', [ChatHistoryReportController::class, 'getChatHistory'])->name('chatHistory');
        Route::get('printChatPdf', [ChatHistoryReportController::class, 'printPdf'])->name('printChatPdf');
        Route::get('partnerWiseEarning', [PartnerWiseEarningController::class, 'getPartnerWiseEarning'])->name('partnerWiseEarning');
        Route::get('printPartnerWisePdf', [PartnerWiseEarningController::class, 'printPdf'])->name('printPartnerWisePdf');
        Route::get('earning-report', [EarningController::class, 'getEarning'])->name('earning-report');
         Route::post('earning-report', [EarningController::class, 'getEarning'])->name('earning-report');
        Route::get('print'.$professionTitle.'Earning', [EarningController::class, 'printPdf'])->name('printAstrologerEarning');
        Route::get('orderrequest', [OrderRequestController::class, 'getOrderRequest'])->name('orderrequest');
        Route::post('orderrequest', [OrderRequestController::class, 'getOrderRequest'])->name('orderrequest');
        Route::get('orders', [OrderController::class, 'getOrders'])->name('orders');
        Route::post('orders', [OrderController::class, 'getOrders'])->name('orders');




        Route::post('changeOrder', [OrderController::class, 'changeOrderStatus'])->name('changeOrder');
        Route::get('setOrderRequest/{page}', [OrderRequestController::class, 'setOrderRequestPage'])->name('setOrderRequestPage');
        Route::get('printOrderRequest', [OrderRequestController::class, 'printPdf'])->name('printOrder');
        Route::get('printReportPdf', [ReportRequestController::class, 'printPdf'])->name('printReport');
        Route::post('/save-token', [FCMController::class, 'index'])->name('save-token');
        Route::post('/createChat', [ChatController::class, 'createChat'])->name('createChat');
        Route::get('tickets/chats/{id?}', [ChatController::class, 'getFireStoredata'])->name('chats');
        Route::post('closeTicket', [TicketController::class, 'closeTicket'])->name('closeTicket');
        Route::post('pauseTicket', [TicketController::class, 'pauseTicket'])->name('pauseTicket');
        Route::post('helpSupport/add', [HelpSupportController::class, 'addHelpSupport'])->name('addHelpSupport');
        Route::post('helpSupport/edit', [HelpSupportController::class, 'editHelpSupport'])->name('editHelpSupport')->middleware('permission:edit');
        Route::get('helpSupport', [HelpSupportController::class, 'getHelpSupport'])->name('helpSupport');
        Route::post('helpSupportSubCategory/add', [HelpSupportController::class, 'addHelpSupportSubCategory'])->name('addHelpSupportSubCategory')->middleware('permission:add');
        Route::get('helpSupportsubCategory/{helpSupportId?}', [HelpSupportController::class, 'getHelpSupportSubCategory'])->name('helpSupportsubCategory');
        Route::post('helpsupportsubsubcategory/add', [HelpSupportController::class, 'addHelpSupportSubSubCategory'])->name('addHelpSupportSubSubCategory')->middleware('permission:add');
        Route::get('helpSupportsubsubCategory/{helpSupportSubCategoryId?}', [HelpSupportController::class, 'getHelpSupportSubSubCategory'])->name('helpSupportsubsubCategory');
        Route::post('editHelpSupportSubCategory', [HelpSupportController::class, 'editHelpSupportSubCategory'])->name('editHelpSupportSubCategory')->middleware('permission:edit');
        Route::delete('deleteHelpSupport', [HelpSupportController::class, 'deleteHelpSupport'])->name('deleteHelpSupport')->middleware('permission:delete');
        Route::delete('deleteSubSupport', [HelpSupportController::class, 'deleteSubSupport'])->name('deleteSubSupport')->middleware('permission:delete');
        Route::post('editHelpSupportSubSubCategory', [HelpSupportController::class, 'editHelpSupportSubSubCategory'])->name('editHelpSupportSubSubCategory')->middleware('permission:edit');
        Route::delete('deleteHelpSupportSubSubCategory', [HelpSupportController::class, 'deleteHelpSupportSubSubCategory'])->name('deleteHelpSupportSubSubCategory')->middleware('permission:delete');
        Route::get('dailyHoroscope', [DailyHoroScopeController::class, 'getDailyHoroscope'])->name('dailyHoroscope');
        Route::post('addDailyHoroscope', [DailyHoroScopeController::class, 'addDailyHoroscope'])->name('addDailyHoroscope');
        Route::get('dailyHoroscope/edit', [DailyHoroScopeController::class, 'redirectEditDailyHoroscope'])->name('redirectEditDailyHoroscope');
        Route::get('horoscope/edit', [HoroscopeController::class, 'redirectEditHoroscope'])->name('redirectEditHoroscope');
        Route::post('editDailyHoroscope', [DailyHoroScopeController::class, 'editDailyHoroscope'])->name('editDailyHoroscope')->middleware('permission:edit');
        Route::get('dailyHoroscopeInsight', [DailyHoroScopeInsightController::class, 'getDailyHoroscopeInsight'])->name('dailyHoroscopeInsight');
        Route::get('getDailyHoroScopeInsight/{id}', [DailyHoroScopeInsightController::class, 'filterDailyHoroscopeInsight'])->name('getDailyHoroScopeInsight');
        Route::post('addDailyHoroscopeInsight', [DailyHoroScopeInsightController::class, 'addDailyHoroscopeInsight'])->name('addDailyHoroscopeInsight')->middleware('permission:add');
        Route::post('editDailyHoroscopeInsight', [DailyHoroScopeInsightController::class, 'editDailyHoroscopeInsight'])->name('editDailyHoroscopeInsight')->middleware('permission:edit');
        Route::delete('deleteHoroscopeInsight', [DailyHoroScopeInsightController::class, 'deleteHoroscopeInsight'])->name('deleteHoroscopeInsight');
        Route::delete('deleteHoroscope', [DailyHoroScopeController::class, 'deleteHoroscope'])->name('deleteHoroscope')->middleware('permission:delete');
        Route::get('horoscope', [HoroscopeController::class, 'getHoroscope'])->name('horoscope');
        Route::post('horoscope', [HoroscopeController::class, 'getHoroscope'])->name('horoscope');
		 Route::get('yearlyhoroscope', [HoroscopeController::class, 'getyearlyHoroscope'])->name('yearlyhoroscope');
        Route::post('yearlyhoroscope', [HoroscopeController::class, 'getyearlyHoroscope'])->name('yearlyhoroscope');
        Route::post('dailyHoroscope', [DailyHoroScopeController::class, 'getDailyHoroscope'])->name('getDailyHoroscope');
        Route::post('dailyHoroscopeInsight', [DailyHoroScopeInsightController::class, 'getDailyHoroscopeInsight'])->name('dailyHoroscopeInsight');
        Route::post('addHoroscope', [HoroscopeController::class, 'addHoroscope'])->name('addHoroscope')->middleware('permission:add');
        Route::post('loginApi', [LoginController::class, 'loginApi'])->name('loginApi');
        Route::post('editHoroscope', [HoroscopeController::class, 'editHoroscope'])->name('editHoroscope')->middleware('permission:edit');
        Route::delete('deleteHoro', [HoroscopeController::class, 'deleteHoroscope'])->name('deleteHoro')->middleware('permission:delete');
        Route::delete('deleteVideo', [AdsVideoController::class, 'deleteVideo'])->name('deleteVideo')->middleware('permission:delete');
        Route::delete('deleteNews', [NewsController::class, 'deleteNews'])->name('deleteNews')->middleware('permission:delete');
        Route::post('verified'.$professionTitle, [DashboardController::class, 'verifiedAstrologer'])->name('verifiedAstrologer');
        Route::get('pagination/fetch_data', [CustomerController::class, 'fetch_data'])->name('fetch_data');
        Route::get('feedback', [AppFeedbackController::class, 'getAppFeedback'])->name('feedback');
        Route::get('customerProfile', [DefaultImageController::class, 'getDefaultImage'])->name('customerProfile');
        Route::post('customerProfile', [DefaultImageController::class, 'getDefaultImage'])->name('customerProfile');
        Route::post('addDefaultProfile', [DefaultImageController::class, 'addDefaultImage'])->name('addDefaultProfile')->middleware('permission:add');
        Route::post('editCustomerProfile', [DefaultImageController::class, 'updateDefaultImage'])->name('editCustomerProfile')->middleware('permission:edit');
        Route::post('customerProfileApi', [DefaultImageController::class, 'activeInactiveDefaultProfile'])->name('customerProfileApi');

        Route::get($professionTitle.'/add', [AstrologerController::class, 'addAstrologer'])->name('addAstrologer');
        Route::post('add'.$professionTitle.'Api', [AstrologerController::class, 'addAstrologerApi'])->name('addAstrologerApi')->middleware('permission:add');
        Route::get($professionTitle.'s/edit/{id}', [AstrologerController::class, 'editAstrologer'])->name('edit-astrologer');
        Route::post('edit'.$professionTitle.'Api', [AstrologerController::class, 'editAstrologerApi'])->name('editAstrologerApi')->middleware('permission:edit');
        
        // Astrologer Service Manager
        Route::get('astrologer-services/{id}', [App\Http\Controllers\Admin\AstrologerServiceController::class, 'getServices'])->name('astrologer-services-get');
        Route::post('astrologer-services/{id}', [App\Http\Controllers\Admin\AstrologerServiceController::class, 'saveServices'])->name('astrologer-services-save');
        Route::post('astrologer-service-delete', [App\Http\Controllers\Admin\AstrologerServiceController::class, 'deleteService'])->name('astrologer-service-delete');


        Route::delete('deleteReview', [ReportBlockController::class, 'deleteReview'])->name('deleteReview')->middleware('permission:delete');
        Route::delete('deleteBlog', [BlogController::class, 'deleteBlog'])->name('deleteBlog')->middleware('permission:edit');
        Route::delete('deleteRechargeAmount', [RechargeController::class, 'deleteRechargeAmount'])->name('deleteRechargeAmount')->middleware('permission:delete');
        Route::get('rechargeAmount', [RechargeController::class, 'getRechargeAmount'])->name('rechargeAmount');
        Route::post('rechargeAmount', [RechargeController::class, 'getRechargeAmount'])->name('rechargeAmount');
        Route::post('addRechargeAmount', [RechargeController::class, 'addRechargeAmount'])->name('addRechargeAmount')->middleware('permission:add');
        Route::post('editRechargeAmount', [RechargeController::class, 'editRechargeAmount'])->name('editRechargeAmount')->middleware('permission:edit');
        Route::get('contactlist', [AppFeedbackController::class, 'contactList'])->name('contactlist');
        Route::get('/contact/details', [AppFeedbackController::class, 'details'])->name('contact.details');


        Route::get('horoscopeFeedback', [DailyHoroScopeController::class, 'getHoroscopeFeedback'])->name('horoscopeFeedback');
        Route::post('horoscopeFeedback', [DailyHoroScopeController::class, 'getHoroscopeFeedback'])->name('horoscopeFeedback');
        Route::post('teamRole', [TeamRoleController::class, 'getTeamRole'])->name('teamRole');
        Route::get('teamRole', [TeamRoleController::class, 'getTeamRole'])->name('teamRole');
        Route::delete('deleteRole', [TeamRoleController::class, 'deleteTeamRole'])->name('deleteRole')->middleware('permission:delete');
        Route::post('addTeamRoleApi', [TeamRoleController::class, 'addTeamRoleApi'])->name('addTeamRoleApi')->middleware('permission:add');
        Route::post('editTeamRoleApi', [TeamRoleController::class, 'editTeamRoleApi'])->name('editTeamRoleApi')->middleware('permission:edit');
        Route::get('teamRole/add', [TeamRoleController::class, 'redirectAddTeamRole'])->name('teamRole/add');
        Route::get('teamRole/edit/{id}', [TeamRoleController::class, 'redirectEditTeamRole'])->name('teamRole/edit/{id}');
        Route::get('team-list', [TeamRoleController::class, 'getTeamMember'])->name('team-list');
        Route::post('team-list', [TeamRoleController::class, 'getTeamMember'])->name('team-list');
        Route::post('addTeamApi', [TeamRoleController::class, 'addTeamApi'])->name('addTeamApi')->middleware('permission:add');
        Route::delete('deleteMember', [TeamRoleController::class, 'deleteTeamMember'])->name('deleteMember')->middleware('permission:delete');
        Route::post('editTeamMemberApi', [TeamRoleController::class, 'editTeamMemberApi'])->name('editTeamMemberApi')->middleware('permission:edit');
        // Route::get('teamRole/add', [TeamRoleController::class, ''])->name('teamRole/add');

        Route::post('rechargewallet', [CustomerController::class, 'rechargewallet'])->name('rechargewallet');

        // Story Related
         Route::get('createStory', [StoryController::class, 'createStory'])->name('story-create');
          Route::post('addStory', [StoryController::class, 'addStory'])->name('story-add');
        Route::get('getStory', [StoryController::class, 'getStory'])->name('story-list');

        Route::delete('deleteStory', [StoryController::class, 'deleteStory'])->name('deleteStory')->middleware('permission:delete');


                //----------------------------------------------------------------Astro AI Settings & Chat History--------------------------------------------------------
                Route::get('ai-counsellors', [\App\Http\Controllers\Admin\AstroAiAdminController::class, 'settings'])->name('ai.astrologers');
                Route::get('astro-ai/settings', [\App\Http\Controllers\Admin\AstroAiAdminController::class, 'settings'])->name('admin.astroAiSettings');
                Route::post('astro-ai/settings', [\App\Http\Controllers\Admin\AstroAiAdminController::class, 'updateSettings'])->name('admin.astroAiUpdateSettings');
                Route::delete('astro-ai/banners/{id}', [\App\Http\Controllers\Admin\AstroAiAdminController::class, 'deleteBanner'])->name('admin.astroAiDeleteBanner');
                Route::delete('astro-ai/profile-image', [\App\Http\Controllers\Admin\AstroAiAdminController::class, 'deleteProfileImage'])->name('admin.astroAiDeleteProfileImage');

                Route::get('astro-ai/chat-history', [\App\Http\Controllers\Admin\AstroAiAdminController::class, 'chatHistory'])->name('admin.astroAiChatHistory');
                Route::delete('astro-ai/chat-history/{id}', [\App\Http\Controllers\Admin\AstroAiAdminController::class, 'deleteChatHistory'])->name('admin.astroAiDeleteChatHistory');

                Route::get('create-ai-counsellor',[AiAstrologerController::class, 'create'])->name('create.ai.astrologer');
                Route::post('store-ai-astrologers',[AiAstrologerController::class, 'store'])->name('store.ai.astrologer');
                Route::post('ai-astrologers-search',[AiAstrologerController::class, 'search'])->name('ai.astrologers.search');
                Route::get('edit-ai-counsellor/{slug}',[AiAstrologerController::class, 'edit'])->name('edit.ai.astrologer');
                Route::post('update-ai-astrologers/{id}',[AiAstrologerController::class, 'update'])->name('update.ai.astrologer');
                Route::delete('delete-ai-astrologers/{id}', [AiAstrologerController::class, 'destroy'])->name('delete.ai.astrologer');
                Route::post('ai-chat-page',[AiAstrologerController::class, 'aiChatButton'])->name('ai.chat.page');
                Route::get('ai-chatting-page',[AiAstrologerController::class, 'aiChattingPage'])->name('ai.chatting.page');


                Route::get('ai-chat-list',[AiAstrologerController::class, 'aiAstrologerList'])->name('ai.chat.list');
                Route::post('/ask-chatgpt', [ChatGPTController::class, 'ask'])->name('ask.chatgpt');
                Route::post('/ask-master', [ChatGPTController::class, 'askMaster'])->name('ask.master');

                Route::post('/store-ai-chat-history', [AiAstrologerController::class, 'storeAiChatHistory'])->name('store.ai.chat.history');

                // Route::post('/ai-chat-bot', [AiAstrologerController::class, 'aiChatBot'])->name('ai.chat.bot');
                Route::get('check-user-balance',[MasterAiChatBotController::class, 'checkUserBalance'])->name('check.user.balance');
                Route::get('master-chat-page',[MasterAiChatBotController::class, 'masterChatPage'])->name('master.chat.page');

                Route::get('master-ai-chat-bot',[MasterAiChatBotController::class, 'index'])->name('ai.chat.bot');
                Route::get('create-master-ai-chat-bot',[MasterAiChatBotController::class, 'create'])->name('create.ai.chat.bot');
                Route::post('store-master-ai-chat-bot',[MasterAiChatBotController::class, 'store'])->name('store.ai.chat.bot');
                Route::get('edit-master-ai-chat-bot/{slug}',[MasterAiChatBotController::class, 'edit'])->name('edit.ai.chat.bot');
                Route::post('update-master-ai-chat-bot/{id}',[MasterAiChatBotController::class, 'update'])->name('update.ai.chat.bot');
                Route::delete('delete-master-ai-chat-bot/{id}', [MasterAiChatBotController::class, 'destroy'])->name('delete.ai.chat.bot');
                Route::post('/store-master-ai-chat-history', [MasterAiChatBotController::class, 'storeMasterAiChatHistory'])->name('store.master.ai.chat.history');

                //----------------------------------------------------------------history-ai-chat----------------------------------------------------------------
                Route::get('export-ai-chat-csv', [AiAstroHistoryController::class, 'exportAiChatCSV'])->name('export.ai.chat.CSV');
                Route::get('ai-chat-history', [AiAstroHistoryController::class, 'setAiChatHistoryPage'])->name('ai.astrologers.chat.history');
                Route::post('ai-chat-history', [AiAstroHistoryController::class, 'getAiChatHistory'])->name('ai.astrologers.chat.history');
                Route::get('print-ai-chat-Pdf', [AiAstroHistoryController::class, 'printAiPdf'])->name('print.ai.chat.Pdf');

                //----------------------------------------------------------------AI Reading (Palm & Face)--------------------------------------------------------
                Route::get('ai-reading/orders', [AiReadingAdminController::class, 'orders'])->name('admin.aiReadingOrders');
                Route::get('ai-reading/view-pdf/{id}', [AiReadingAdminController::class, 'viewPdf'])->name('admin.aiReadingViewPdf');
                Route::post('ai-reading/regenerate/{id}', [AiReadingAdminController::class, 'regenerate'])->name('admin.aiReadingRegenerate');
                Route::post('ai-reading/refund/{id}', [AiReadingAdminController::class, 'refund'])->name('admin.aiReadingRefund');
                Route::delete('ai-reading/orders/{id}', [AiReadingAdminController::class, 'deleteOrder'])->name('admin.aiReadingDeleteOrder');

                Route::get('ai-reading/settings', [AiReadingAdminController::class, 'settings'])->name('admin.aiReadingSettings');
                Route::post('ai-reading/settings', [AiReadingAdminController::class, 'updateSettings'])->name('admin.aiReadingUpdateSettings');
                Route::delete('ai-reading/profile-image/{type}', [AiReadingAdminController::class, 'deleteProfileImage'])->name('admin.aiReadingDeleteProfileImage');
                Route::delete('ai-reading/banners/{id}', [AiReadingAdminController::class, 'deleteBanner'])->name('admin.aiReadingDeleteBanner');
                Route::post('ai-reading/content', [AiReadingAdminController::class, 'storeContent'])->name('admin.aiReadingStoreContent');
                Route::post('ai-reading/content/{id}', [AiReadingAdminController::class, 'updateContent'])->name('admin.aiReadingUpdateContent');
                Route::delete('ai-reading/content/{id}', [AiReadingAdminController::class, 'deleteContent'])->name('admin.aiReadingDeleteContent');

    });
    Route::get('/order/invoice/{id}', [OrderController::class, 'downloadInvoice'])->name('order.invoice');


    Route::post('/update-section-status', [AstrologerController::class, 'updateSectionStatus'])->name('updateSections')->middleware('permission:status');


    Route::get('admin/puja-categories', [AstrologerCategoryController::class, 'pujaCategoryList'])->name('puja-categories-list');
    Route::post('admin/add-puja-category', [AstrologerCategoryController::class, 'addPujaCategory'])->name('addPujaCategory')->middleware('permission:add');
    Route::post('admin/edit-puja-category', [AstrologerCategoryController::class, 'editPujaCategory'])->name('editPujaCategory')->middleware('permission:edit');
    Route::post('admin/puja-category-status', [AstrologerCategoryController::class, 'PujaCategoryStatus'])->name('PujaCategoryStatus')->middleware('permission:status');


    Route::get('admin/puja-subcategories', [AstrologerCategoryController::class, 'pujaSubCategories'])->name('puja-subcategories-list');
    Route::post('admin/add-puja-subcategory', [AstrologerCategoryController::class, 'addPujaSubCategory'])->name('addPujaSubCategory')->middleware('permission:add');
    Route::post('admin/edit-puja-subcategory', [AstrologerCategoryController::class, 'editPujaSubCategory'])->name('editPujaSubCategory')->middleware('permission:edit');
    Route::post('admin/puja-subcategory-status', [AstrologerCategoryController::class, 'PujaSubCategoryStatus'])->name('PujaSubCategoryStatus')->middleware('permission:status');

        Route::get('admin/puja-recommend', [PujaController::class, 'pujaRecommend'])->name('pujaRecommend');

            // Astrologer puja list
    Route::get($professionTitle.'/puja-list', [PujaController::class, 'getAstrologerPuja'])->name('astrologer-puja-list');
        Route::post($professionTitle.'/puja-list', [PujaController::class, 'getAstrologerPuja'])->name('astrologer-puja-list');
    Route::post('admin/adminPujaApproveStatus', [PujaController::class, 'adminPujaApproveStatus'])->name('adminPujaApproveStatus');

    Route::get('admin/puja-package/add', [PujaPackageController::class, 'addpujapackage'])->name('add-pujapackage');
      Route::get('admin/puja/view/{id}', [PujaController::class, 'viewpuja'])->name('view-puja');
    Route::post('admin/puja-package/store', [PujaPackageController::class, 'store'])->name('puja-package.store')->middleware('permission:add');
    Route::get('admin/puja-package', [PujaPackageController::class, 'getpujapackage'])->name('package-list');
    Route::delete('admin/deletePujaPackage', [PujaPackageController::class, 'deletePujaPackage'])->name('deletePujaPackage')->middleware('permission:delete');
    Route::post('admin/puja-package/update/{id}', [PujaPackageController::class, 'update'])->name('puja-package.update')->middleware('permission:edit');
    Route::get('admin/puja-package/edit/{id}', [PujaPackageController::class, 'editpackage'])->name('edit-pujapackage');
    Route::post('admin/PackageStatus', [PujaPackageController::class, 'PackageStatus'])->name('PackageStatus')->middleware('permission:status');
    Route::get('admin/puja-faq', [PujaPackageController::class, 'pujaFaqList'])->name('puja-faq-list');
    Route::post('admin/add-puja-faq', [PujaPackageController::class, 'addPujaFaq'])->name('addPujaFaq')->middleware('permission:add');
    Route::post('admin/edit-puja-faq', [PujaPackageController::class, 'editPujaFaq'])->name('editPujaFaq')->middleware('permission:edit');
    Route::delete('admin/deletePujaFaq', [PujaPackageController::class, 'deletePujaFaq'])->name('deletePujaFaq')->middleware('permission:delete');

    Route::get('admin/puja/add', [PujaController::class, 'AddPuja'])->name('add-puja');
    Route::post('admin/puja/store', [PujaController::class, 'store'])->name('puja.store')->middleware('permission:add');
    Route::get('admin/puja-list', [PujaController::class, 'getPujaList'])->name('puja-list');
    Route::post('admin/PujaStatus', [PujaController::class, 'PujaStatus'])->name('PujaStatus')->middleware('permission:status');
    Route::delete('admin/deletePuja', [PujaController::class, 'deletePuja'])->name('deletePuja')->middleware('permission:delete');
        Route::get('admin/puja/edit/{id}', [PujaController::class, 'editpuja'])->name('edit-puja');
    Route::post('admin/puja/update/{id}', [PujaController::class, 'update'])->name('puja.update')->middleware('permission:edit');

    Route::get('admin/puja-order-list', [PujaController::class, 'getPujaOrderList'])->name('puja-order-list');
    Route::get('puja-order-list', [PujaController::class, 'getPujaOrderList']);
    Route::get('admin/consultation-bookings', [ConsultationBookingAdminController::class, 'getConsultationBookings'])->name('consultation-bookings');
    Route::post('admin/consultation-bookings', [ConsultationBookingAdminController::class, 'getConsultationBookings'])->name('consultation-bookings');
    Route::get('consultation-bookings', [ConsultationBookingAdminController::class, 'getConsultationBookings']);
    Route::post('consultation-bookings', [ConsultationBookingAdminController::class, 'getConsultationBookings']);

    // Promo Codes (admin role + add/edit/status/delete permissions enforced in PromoCodeAdminController)
    Route::get('promo-codes', [\App\Http\Controllers\Admin\PromoCodeAdminController::class, 'index'])->name('promo-codes');
    Route::post('promo-codes', [\App\Http\Controllers\Admin\PromoCodeAdminController::class, 'store'])->name('promo-codes.store');
    Route::post('promo-codes/{id}/update', [\App\Http\Controllers\Admin\PromoCodeAdminController::class, 'update'])->whereNumber('id')->name('promo-codes.update');
    Route::post('promo-codes/{id}/status', [\App\Http\Controllers\Admin\PromoCodeAdminController::class, 'toggleStatus'])->whereNumber('id')->name('promo-codes.status');
    Route::post('promo-codes/{id}/delete', [\App\Http\Controllers\Admin\PromoCodeAdminController::class, 'destroy'])->whereNumber('id')->name('promo-codes.destroy');
    Route::get('promo-codes/{id}/usage', [\App\Http\Controllers\Admin\PromoCodeAdminController::class, 'usage'])->whereNumber('id')->name('promo-codes.usage');
    Route::post('admin/consultation-booking/reassign', [ConsultationBookingAdminController::class, 'reassignPractitioner'])->name('consultation-booking.reassign');
    Route::post('consultation-booking/reassign', [ConsultationBookingAdminController::class, 'reassignPractitioner']);
    Route::post('admin/consultation-booking/reschedule', [ConsultationBookingAdminController::class, 'adminReschedule'])->name('consultation-booking.reschedule');
    Route::post('consultation-booking/reschedule', [ConsultationBookingAdminController::class, 'adminReschedule']);
    Route::post('admin/consultation-booking/cancel', [ConsultationBookingAdminController::class, 'cancelBooking'])->name('consultation-booking.cancel');
    Route::post('consultation-booking/cancel', [ConsultationBookingAdminController::class, 'cancelBooking']);
    Route::get('admin/consultation-booking/{id}/details', [ConsultationBookingAdminController::class, 'getBookingDetails'])->name('consultation-booking.details');
    Route::get('consultation-booking/{id}/details', [ConsultationBookingAdminController::class, 'getBookingDetails']);
    Route::post('admin/update-puja-order', [PujaController::class, 'PujaOrderupdate'])->name('puja-order.update');
    Route::post('update-puja-order', [PujaController::class, 'PujaOrderupdate']);
    Route::post('admin/puja-order/confirm', [PujaController::class, 'confirmOrder'])->name('puja-order.confirm');
    Route::post('puja-order/confirm', [PujaController::class, 'confirmOrder']);
    Route::post('admin/puja-order/reschedule', [PujaController::class, 'rescheduleOrder'])->name('puja-order.reschedule');
    Route::post('puja-order/reschedule', [PujaController::class, 'rescheduleOrder']);
    Route::post('admin/puja-order/cancel', [PujaController::class, 'cancelOrder'])->name('puja-order.cancel');
    Route::post('puja-order/cancel', [PujaController::class, 'cancelOrder']);
    Route::get('admin/puja-order/{id}/details', [PujaController::class, 'getOrderDetails'])->name('puja-order.details');
    Route::get('puja-order/{id}/details', [PujaController::class, 'getOrderDetails']);

    Route::get('exotelReport', [ReportController::class, 'exotelReport'])->name('exotel-report-list');
    Route::post('exotelReport', [ReportController::class, 'exotelReport'])->name('exotel-report-list');


       // Course Related Routes
    Route::get('course-categories', [CourseController::class, 'courseCategoryList'])->name('course-categories-list');
    Route::post('add-course-category', [CourseController::class, 'addCourseCategory'])->name('addCourseCategory')->middleware('permission:add');
    Route::post('edit-course-category', [CourseController::class, 'editCourseCategory'])->name('editCourseCategory')->middleware('permission:edit');
    Route::post('course-category-status', [CourseController::class, 'CourseCategoryStatus'])->name('CourseCategoryStatus')->middleware('permission:status');


     Route::get('course', [CourseController::class, 'CourseList'])->name('CourseList-list');
     Route::post('add-course', [CourseController::class, 'addCourse'])->name('addCourse')->middleware('permission:add');
     Route::post('edit-course', [CourseController::class, 'editCourse'])->name('editCourse')->middleware('permission:edit');
     Route::post('course-status', [CourseController::class, 'CourseStatus'])->name('CourseStatus')->middleware('permission:status');
     Route::delete('delete-course', [CourseController::class, 'deleteCourse'])->name('deleteCourse')->middleware('permission:delete');

     Route::get('course-chapter', [CourseController::class, 'CourseChapterList'])->name('course-chapter-list');
     Route::get('course-chapter/edit/{id}', [CourseController::class, 'editCourseChapter'])->name('edit-CourseChapter');
     Route::get('add-course-chapter', [CourseController::class, 'viewCourseChapter'])->name('viewCourseChapter');
     Route::post('add-course-chapter', [CourseController::class, 'addCourseChapter'])->name('addCourseChapter')->middleware('permission:add');
     Route::post('course-chapter/update/{id}', [CourseController::class, 'updateCourseChapter'])->name('updateCourseChapter')->middleware('permission:edit');
     Route::post('edit-course-chapter', [CourseController::class, 'editCourseChapter'])->name('editCourseChapter');
     Route::post('course-chapter-status', [CourseController::class, 'CourseChapterStatus'])->name('CourseChapterStatus')->middleware('permission:status');
     Route::delete('delete-course-chapter', [CourseController::class, 'deleteCourseChapter'])->name('deleteCourseChapter')->middleware('permission:delete');
     Route::get('course-orders', [CourseController::class, 'courseOrderList'])->name('courseOrderList');
        Route::post('editTotalOrder', [AstrologerController::class, 'editTotalOrder'])->name('editTotalOrder');



    Route::get('profile-boost', [ProfileBoostController::class, 'addProfileBoost'])->name('profile-boost');
     Route::post('profile/store', [ProfileBoostController::class, 'store'])->name('profile.store')->middleware('permission:add');
     Route::get('profile-list', [ProfileBoostController::class, 'getProfileList'])->name('profile-list');

    Route::get('profile-list/edit/{id}', [ProfileBoostController::class, 'editprofileboost'])->name('profile-boost');
    Route::post('profile-list/update/{id}', [ProfileBoostController::class, 'update'])->name('profile-boost.update')->middleware('permission:edit');

    Route::get('kundali-prices', [KundaliReportController::class, 'kundaliPrices'])->name('kundali-prices');
    Route::post('editkundaliAmount', [KundaliReportController::class, 'editkundaliAmount'])->name('editkundaliAmount')->middleware('permission:edit');

    Route::get('referral-settings', [ReferralController::class, 'editReferral'])->name('referral-settings');
    Route::post('update-referral-settings', [ReferralController::class, 'updateReferral'])->name('update-referral-settings')->middleware('permission:edit');

    Route::get('cashback-settings', [\App\Http\Controllers\Admin\CashbackSettingController::class, 'index'])->name('cashback-settings');
    Route::post('update-cashback-settings', [\App\Http\Controllers\Admin\CashbackSettingController::class, 'update'])->name('update-cashback-settings')->middleware('permission:edit');

    Route::get('userchats', [ChatController::class, 'Userchats'])->name('user-chats');
    Route::get('userchats/{id?}', [ChatController::class, 'getUserChatdata'])->name('userviewchat')->middleware('permission:data-monitoring');

    Route::get('chat-monitoring', [DataMonitorController::class, 'chatsMonitoring'])->name('chats.monitoring');
    Route::get('chat-monitoring/{id?}', [DataMonitorController::class, 'dataMonitoringUser'])->name('data.monitoring.user')->middleware('permission:data-monitoring');
    Route::get('user-chat-monitoring/{id?}', [DataMonitorController::class, 'userDataMonitoringId'])->name('user.data.monitoring.id')->middleware('permission:data-monitoring');
    Route::get('calls-monitoring', [DataMonitorController::class, 'callsMonitoring'])->name('calls.monitoring');

    // Route::get('chat-monitoring-defaulter/{id?}', [DataMonitorController::class, 'dataMonitoringDefaulter'])->name('data.monitoring.defaulter')->middleware('permission:data-monitoring');

    Route::get('block-keywords', [DataMonitorController::class, 'blockKeywords'])->name('block.keywords');
    Route::get('create-keywords', [DataMonitorController::class, 'createKeywords'])->name('create.keywords');
    Route::post('store-keyword', [DataMonitorController::class, 'storeKeyword'])->name('store.keyword')->middleware('permission:add');
    Route::get('keyword-edit/{id}', [DataMonitorController::class, 'editKeyword'])->name('edit.keyword');
    Route::post('keyword-update/{id}', [DataMonitorController::class, 'updateKeyword'])->name('update.keyword')->middleware('permission:edit');
    Route::delete('keyword-delete/{id}', [DataMonitorController::class, 'deleteKeyword'])->name('delete.keyword')->middleware('permission:delete');


    Route::get('profile-boost-history', [ProfileBoostController::class, 'profileBoostHistory'])->name('profileBoostHistory');
    Route::get('product-reccomend', [OrderController::class, 'productRecommend'])->name('productRecommend');

    Route::get('assistants', [AstrologerController::class, 'astrologerAssistant'])->name('astrologerAssistant');
    Route::delete('deleteassistant', [AstrologerController::class, 'deleteassistant'])->name('deleteassistant')->middleware('permission:delete');

  // Admin Earning
   Route::get('adminEarnings', [EarningController::class, 'adminEarnings'])->name('adminEarnings')->middleware('web');
    Route::post('adminEarnings', [EarningController::class, 'adminEarnings'])->name('adminEarnings');
    Route::get('printAdminEarnings', [EarningController::class, 'printAdminEarnings'])->name('printAdminEarnings');
    Route::get('exportAdminEarningCSV', [EarningController::class, 'exportAdminEarningCSV'])->name('exportAdminEarningCSV');


     // Partner Earnings
    Route::get($professionTitle.'-earning', [EarningController::class, 'astrologerEarning'])->name('astrologerEarning');

        // Astrologer Document
    Route::get('document', [AstrologerDocumentController::class, 'document'])->name('document');
    Route::get('astrologer-document/{filename}', [AstrologerDocumentController::class, 'showDocument'])->name('admin.astrologer-document');
    Route::post('addDocument', [AstrologerDocumentController::class, 'addDocument'])->name('addDocument')->middleware('permission:add');
    Route::post('editDocument', [AstrologerDocumentController::class, 'editDocument'])->name('editDocument')->middleware('permission:edit');
    Route::delete('deleteDocument', [AstrologerDocumentController::class, 'deleteDocument'])->name('deleteDocument')->middleware('permission:delete');


      // Website Home Faq

    Route::get('web-home-faq', [BlogController::class, 'webFaqList'])->name('web-faq-list');
    Route::post('add-web-faq', [BlogController::class, 'addWebFaq'])->name('addWebFaq')->middleware('permission:add');
    Route::post('edit-web-faq', [BlogController::class, 'editWebFaq'])->name('editWebFaq')->middleware('permission:edit');
    Route::delete('deleteWebFaq', [BlogController::class, 'deleteWebFaq'])->name('deleteWebFaq')->middleware('permission:delete');



    // Email Template
    Route::get('email-template', [EmailTemplateController ::class, 'getEmailTemplate'])->name('getEmailTemplate');
    Route::post('add-email-template', [EmailTemplateController::class, 'addEmailTemplate'])->name('addEmailTemplate');
    Route::post('edit-email-template', [EmailTemplateController::class, 'editEmailTemplate'])->name('editEmailTemplate')->middleware('permission:edit');

        Route::get('app-design', [AppDesignController ::class, 'getAppdesign'])->name('getAppdesign');
    Route::post('app-design-status', [AppDesignController ::class, 'appDesignStatus'])->name('appDesignStatus')->middleware('permission:edit');

        // Training Video From Admin
    Route::get('training-videos', [TrainingVideoController::class, 'getTrainingVideo'])->name('getTrainingVideo')->middleware('permission:add');
    Route::post('training-videos', [TrainingVideoController::class, 'addTrainingVideo'])->name('addTrainingVideo');
    Route::post('edit-training-video', [TrainingVideoController::class, 'editTrainingVideo'])->name('editTrainingVideo')->middleware('permission:edit');
    Route::post('status-training-video', [TrainingVideoController::class, 'statusTrainingVideo'])->name('statusTrainingVideo');
    Route::delete('delete-training-video', [TrainingVideoController::class, 'deleteTrainingVideo'])->name('deleteTrainingVideo')->middleware('permission:delete');


    Route::get('admin-get-tds-comm', [WithdrawlController::class, 'getTdsGst'])->name('admin-get-tds-comm');
    Route::get('/admin/tds-gst/status/{id}/{action}', [WithdrawlController::class, 'changeStatus'])->name('tds-gst.status');
    Route::post('/admin/tds-gst/reject', [WithdrawlController::class, 'reject'])->name('tds-gst.reject');
    Route::get('/admin/tds-gst', [WithdrawlController::class, 'getTdsGst'])->name('tds-gst');

});

    // Delete Routes Added
    Route::delete('deleteAstrologer', [AstrologerController::class, 'deleteAstrologer'])->name('deleteAstrologer');
    Route::delete('deleteAstrologerCategory', [AstrologerCategoryController::class, 'deleteAstrologerCategory'])->name('deleteAstrologerCategory');
    Route::delete('deleteAstrologerType', [AstrologerTypeController::class, 'deleteAstrologerType'])->name('deleteAstrologerType');
    Route::delete('deleteProduct', [AstroMallController::class, 'deleteProduct'])->name('deleteProduct');
    Route::delete('deleteCategory', [AstroMallController::class, 'deleteCategory'])->name('deleteCategory');
    Route::delete('deleteProductSubCategory', [ProductSubCategoryController::class, 'deleteProductSubCategory'])->name('deleteProductSubCategory');
    Route::delete('admin/deletePujaCategory', [AstrologerCategoryController::class, 'deletePujaCategory'])->name('deletePujaCategory');
    Route::delete('admin/deletePujaSubCategory', [AstrologerCategoryController::class, 'deletePujaSubCategory'])->name('deletePujaSubCategory');
    Route::delete('delete-course-category', [CourseController::class, 'deleteCourseCategory'])->name('deleteCourseCategory');
    Route::delete('delete-course-order', [CourseController::class, 'deleteCourseOrder'])->name('deleteCourseOrder');
    Route::delete('deleteBanner', [BannerController::class, 'deleteBanner'])->name('deleteBanner');
    Route::delete('deleteNotification', [NotificationController::class, 'deleteNotification'])->name('deleteNotification');
    Route::delete('deleteDefaultProfile', [DefaultImageController::class, 'deleteDefaultProfile'])->name('deleteDefaultProfile');
    Route::delete('deleteHororScopeSign', [HororScopeSignController::class, 'deleteHororScopeSign'])->name('deleteHororScopeSign');
    Route::delete('deleteReportType', [ReportController::class, 'deleteReportType'])->name('deleteReportType');
    Route::delete('deleteContact', [AppFeedbackController::class, 'deleteContact'])->name('deleteContact');
