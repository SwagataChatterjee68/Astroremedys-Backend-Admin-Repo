<?php

use App\Http\Controllers\Admin\PageManagementController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\frontend\AccountController;
use App\Http\Controllers\frontend\Astrologer\AstrologerController as FrontendAstrologerController;
use App\Http\Controllers\frontend\Astrologer\AuthController as AstrologerAuthController;
use App\Http\Controllers\frontend\Astrologer\CallController;
use App\Http\Controllers\frontend\Astrologer\ChatController;
use App\Http\Controllers\frontend\Astrologer\HomeController as AstrologerHomeController;
use App\Http\Controllers\frontend\Astrologer\HoroscopeController as AstrologerHoroscopeController;
use App\Http\Controllers\frontend\Astrologer\PujaController as AstrologerPujaController;
use App\Http\Controllers\frontend\AstrologerCallController;
use App\Http\Controllers\frontend\AstrologerChatController;
use App\Http\Controllers\frontend\Astrologer\ProfileBoostController;
use App\Http\Controllers\frontend\AstrologerController;
use App\Http\Controllers\frontend\AuthController;
use App\Http\Controllers\frontend\BlogController;
use App\Http\Controllers\frontend\HomeController;
use App\Http\Controllers\frontend\HoroscopeController;
use App\Http\Controllers\frontend\KundaliController;
use App\Http\Controllers\frontend\PageManagementController as FrontendPageManagementController;
use App\Http\Controllers\frontend\PublicAccountDeletionController;
use App\Http\Controllers\frontend\ProductController;
use App\Http\Controllers\frontend\ReportController;
use App\Http\Controllers\frontend\WalletController;
use Symfony\Component\HttpFoundation\Session\Session;
use App\Http\Controllers\frontend\PujaController;
use App\Http\Controllers\frontend\BroadcastController;
use App\Http\Controllers\frontend\DefaulterMessageController;
use App\Http\Controllers\API\Astrologer\LiveAstroController;



try {
    if (Schema::hasTable('systemflag')) {
        $professionTitle = DB::table('systemflag')
            ->where('name', 'professionTitle')
            ->value('value'); // you can use value() directly instead of select()->first()
    } else {
        $professionTitle = null;
    }
} catch (\Throwable $e) {
    $professionTitle = null;
}

$professionTitle = strtolower($professionTitle ?: 'partner');


// $prefix='partner';
$session = new Session();
$token = $session->get('token');
header('Authorization:Bearer '.$token);
// header('Content-Type:application/json');
header('Access-Control-Allow-Headers: Origin, Content-Type, Accept, Authorization');
header('Accept:application/json');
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


    Route::get('/sendnotificationjob', function () {
        Artisan::call('queue:work --stop-when-empty');
        return 'Queue processed';
    });


 Route::get('/404', function () {
            return view('pages/404');
        });

        Route::get('testmail', function () {
            return view('testmail');
        });


Route::get('/getDateTime', [AstrologerChatController::class, 'getDateTime'])->name('front.getDateTime');
Route::get('privacyPolicy', [PageManagementController::class, 'privacyPolicy'])->name('privacyPolicy');
Route::get('terms-condition', [PageManagementController::class, 'termscondition'])->name('termscondition');

Route::post('storeSubscriptionId', [HomeController::class, 'storeSubscriptionId'])->name('front.storeSubscriptionId');
Route::post('storeSubscriptionIdForAstro', [AstrologerHomeController::class, 'storeSubscriptionIdForAstro'])->name('storeSubscriptionIdForAstro');

 Route::get('payment', [PaymentController::class, 'payment'])->name('payment');
 Route::post('payment', [PaymentController::class, 'payment'])->name('payment');
 Route::get('payment-success', [PaymentController::class, 'paymentsuccess']);
 Route::post('payment-success', [PaymentController::class, 'paymentsuccess'])->name('payment-success');
 Route::get('payment-failed', [PaymentController::class, 'paymentfailed'])->name('payment-faileds');
 Route::post('payment-failed', [PaymentController::class, 'paymentfailed'])->name('payment-failed');
 Route::get('payment-response', [PaymentController::class, 'paymentsresponse']);
 Route::post('payment-response', [PaymentController::class, 'paymentsresponse'])->name('payment-response');
//  Route::get('payment-process', [PaymentController::class, 'paymentprocess']);
 Route::post('payment-process', [PaymentController::class, 'paymentprocess'])->name('payment-process');
 Route::get('payment-pending', [PaymentController::class, 'paymentpending']);
 Route::post('payment-pending', [PaymentController::class, 'paymentpending'])->name('payment-pending');
 Route::get('payu-merchant-form', [PaymentController::class, 'payumerchantform'])->name('payumerchantform');
 Route::get('paytm-merchant-form', [PaymentController::class, 'paytmmerchantform'])->name('paytmmerchantform');


// Route::group(['prefix' => 'web'], function () {

    Route::post('/verifyOTL', [AuthController::class, 'verifyOTL'])->name('front.verifyOTL');
    Route::post('/userSignUp', [AuthController::class, 'userSignUp'])->name('front.userSignUp');
    Route::post('/verifyOTLAstro', [AstrologerAuthController::class, 'verifyOTLAstro'])->name('front.verifyOTLAstro');

    Route::get('/get-states/{countryId}', [HomeController::class, 'getStates'])->name('front.getStates');
    Route::get('/get-cities/{stateId}', [HomeController::class, 'getCities'])->name('front.getCities');

    Route::get('/', [HomeController::class, 'home'])->name('front.home');
    Route::get('/today-panchang', [HomeController::class, 'todayPanchang'])->name('front.todayPanchang');

    Route::get('/my-appointment', [HomeController::class, 'myAppointment'])->name('my-appointment');
    Route::delete('/appointment/delete/{id}', [HomeController::class, 'deleteAppointment'])->name('appointment.delete');

    Route::get('/astro-appointment', [App\Http\Controllers\frontend\Astrologer\HomeController::class, 'astroAppointment'])->name('astro-appointment');
    Route::delete('/astroappointment/delete/{id}', [App\Http\Controllers\frontend\Astrologer\HomeController::class, 'deleteAstroAppointment'])->name('astroappointment.delete');
    Route::get('/news/{id}', [App\Http\Controllers\frontend\HomeController::class, 'show'])->name('news.show');

    Route::get('/reportlist', [ReportController::class, 'reportList'])->name('front.reportList');
    Route::get('/puja/'.$professionTitle.'/{slug}/{package_id}', [PujaController::class, 'pujaAstrologerList'])->name('front.pujaAstrologerList');
    Route::get('/talk-to-'.$professionTitle, [AstrologerCallController::class, 'talkList'])->name('front.talkList');
    Route::get('/chat-with-'.$professionTitle, [AstrologerChatController::class, 'chatList'])->name('front.chatList');
    Route::get('/'.$professionTitle.'-details/{slug}', [AstrologerController::class, 'astrologerDetails'])->name('front.astrologerDetails');
    Route::get('/panchang', [KundaliController::class, 'getPanchang'])->name('front.getPanchang');
    Route::get('/dailyhoroscope/{slug}', [HoroscopeController::class, 'dailyHoroscope'])->name('front.dailyHoroscope');
    Route::get('/horoscope', [HoroscopeController::class, 'horoScope'])->name('front.horoScope');
    Route::get('/blog', [BlogController::class, 'getBlog'])->name('front.getBlog');
    Route::get('/blog/{slug}', [BlogController::class, 'getBlogDetails'])->name('front.getBlogDetails');
    Route::post('/record-blog-view', [BlogController::class, 'recordView'])->name('front.recordBlogView');
    Route::get('/products', [ProductController::class, 'getproducts'])->name('front.getproducts');
    Route::get('/product/{slug}', [ProductController::class, 'getproductDetails'])->name('front.getproductDetails');
    Route::get('/kundali', [KundaliController::class, 'getkundali'])->name('front.getkundali');
    Route::get('/kundali-matching', [KundaliController::class, 'kundaliMatch'])->name('front.kundaliMatch');
    Route::get('/kundali-match-report', [KundaliController::class, 'kundaliMatchReport'])->name('front.kundaliMatchReport');
    Route::get('/live'.$professionTitle.'s', [AstrologerController::class, 'getLiveAstro'])->name('front.getLiveAstro');
    Route::get('/live', [AstrologerController::class, 'LiveAstroDetails'])->name('front.LiveAstroDetails');
    Route::get('/my-account', [AccountController::class, 'getMyAccount'])->middleware('web')->name('front.getMyAccount');
    Route::get('/my-wallet', [WalletController::class, 'getMyWallet'])->name('front.getMyWallet');
    Route::get('/wallet-recharge', [WalletController::class, 'walletRecharge'])->name('front.walletRecharge');
    Route::get('/verifyOtp', [AuthController::class, 'verifyOtp'])->name('front.verifyOtp');
    Route::get('/logout', [AuthController::class, 'logout'])->name('front.logout');
    Route::post('/updateprofile', [AccountController::class, 'updateprofile'])->name('front.updateprofile');
    Route::get('/deleteAccount', [AccountController::class, 'deleteAccount'])->name('front.deleteAccount');
    Route::post('/my-account/delete', [AccountController::class, 'destroyCustomerAccount'])->middleware('web')->name('front.customerDeleteAccount');
    Route::get('/checkout/{id}', [ProductController::class, 'checkout'])->name('front.checkout');
    Route::get('/my-orders', [ProductController::class, 'myOrders'])->name('front.myOrders');
    Route::get('/my-reports', [ReportController::class, 'getMyReport'])->name('front.getMyReport');
    Route::get('/chat', [AstrologerChatController::class, 'chat'])->name('front.chat');
    Route::get('/customer-chat-status', [AstrologerChatController::class, 'checkChatStatus'])->name('front.customerChatStatus');
    Route::get('/my-chats', [AstrologerChatController::class, 'getMyChat'])->name('front.getMyChat');
     Route::get('/my-ai-chats', [AstrologerChatController::class, 'getMyAiChat'])->name('front.getMyAiChat');
    Route::get('/my-chat-history', [AstrologerChatController::class, 'getChatHistory'])->name('front.getChatHistory');
    Route::get('/call', [AstrologerCallController::class, 'call'])->name('front.call');
    Route::get('/audiocall', [AstrologerCallController::class, 'audiocall'])->name('front.audiocall');
    Route::get('/my-calls', [AstrologerCallController::class, 'getMyCall'])->name('front.getMyCall');
    Route::get('/my-following', [AccountController::class, 'getMyFollowing'])->name('front.getMyFollowing');
    Route::get('/blocked-'.$professionTitle.'', [AccountController::class, 'getblockAstrologer'])->name('front.getblockAstrologer');
    Route::get('privacy-policy', [FrontendPageManagementController::class, 'privacyPolicy'])->name('front.privacyPolicy');
    Route::get('delete-account', [FrontendPageManagementController::class, 'deleteAccountPage'])->middleware('web')->name('front.deleteAccountPage');
    Route::post('delete-account/send-otp', [PublicAccountDeletionController::class, 'sendOtp'])->middleware('web')->name('front.publicDeleteAccount.sendOtp');
    Route::post('delete-account/verify-otp', [PublicAccountDeletionController::class, 'verifyOtp'])->middleware('web')->name('front.publicDeleteAccount.verifyOtp');
    Route::post('delete-account/confirm', [PublicAccountDeletionController::class, 'confirmDelete'])->middleware('web')->name('front.publicDeleteAccount.confirm');
    Route::get('refund-policy', [FrontendPageManagementController::class, 'refundPolicy'])->name('front.refundPolicy');
    Route::get('terms-condition', [FrontendPageManagementController::class, 'termscondition'])->name('front.termscondition');
    Route::get('terms-and-condition', [FrontendPageManagementController::class, 'termsconditionforapp'])->name('front.termsconditionforapp');
    Route::get('privacy-and-policy', [FrontendPageManagementController::class, 'privacyPolicyApp'])->name('front.privacyPolicyApp');
     Route::get('refundPolicy', [FrontendPageManagementController::class, 'refundPolicyApp'])->name('front.refundPolicyApp');
    Route::get('about-us', [FrontendPageManagementController::class, 'aboutus'])->name('front.aboutus');
    Route::get('contact', [FrontendPageManagementController::class, 'contactUS'])->name('front.contact');
    Route::post('savecontactUS', [FrontendPageManagementController::class, 'SavecontactUS'])->name('front.store.contact');
    Route::get('astro-education', [\App\Http\Controllers\frontend\ReportStoreController::class, 'index'])->name('front.astroEducation');
    Route::controller(\App\Http\Controllers\frontend\ReportStoreController::class)->middleware('web')->prefix('astro-education')->group(function () {
        Route::get('report/{key}', 'show')->name('front.report');
        Route::get('report/{key}/details', 'details')->name('front.reportDetails');
        Route::post('report/{key}/details', 'saveDetails')->name('front.reportSaveDetails');
        Route::get('report/{key}/payment', 'payment')->name('front.reportPayment');
        Route::post('report/{key}/payment', 'pay')->name('front.reportPay');
        Route::get('order/{ref}', 'order')->name('front.reportOrder');
    });
    Route::get('astrology-report', [FrontendPageManagementController::class, 'astrologyReport'])->name('front.astrologyReport');
    Route::get('consultation-services', [FrontendPageManagementController::class, 'consultationServices'])->name('front.consultationServices');
    Route::get('consultation-details/{slug?}', [FrontendPageManagementController::class, 'consultationDetails'])->name('front.consultationDetails');
    Route::get('/{slug}', [FrontendPageManagementController::class, 'show'])->name('pages.show');

    Route::get('/'.$professionTitle.'-privacy-policy', [FrontendPageManagementController::class, 'astrologerPrivacyPolicy'])->name('front.astrologerPrivacyPolicy');
    Route::get('/'.$professionTitle.'-terms-condition', [FrontendPageManagementController::class, 'astrologerTermsCondition'])->name('front.astrologerTermsCondition');

    Route::get('/my-puja/list', [PujaController::class, 'getMypujalist'])->name('front.getMypujalist');
    Route::get('/my-'.$professionTitle.'/puja', [PujaController::class, 'myAstrologerPuja'])->name('front.myAstrologerPuja');

    Route::get('/astrologer/{id?}/stories', [HomeController::class, 'getAstrologerStories'])->name('front.getAstrologerStories');
    Route::post('/'.$professionTitle.'/viewstory', [HomeController::class, 'viewstory'])->name('front.viewstory');


    Route::get('astrologer-terms-and-condition', [FrontendPageManagementController::class, 'astrologertermsconditionforapp'])->name('front.astrologertermsconditionforapp');
    Route::get('astrologer-privacy-and-policy', [FrontendPageManagementController::class, 'astrologerprivacyPolicyApp'])->name('front.astrologerprivacyPolicyApp');
// Astrologers Section
Route::middleware(['web'])->prefix($professionTitle)->group(function () use($professionTitle) {
        Route::get('/login', [AstrologerAuthController::class, 'astrologerlogin'])->name('front.astrologerlogin');
        Route::get('/registration', [AstrologerAuthController::class, 'astrologerregister'])->name('front.astrologerregister');
        Route::post('/registration', [AstrologerAuthController::class, 'astrologerstore'])->name('front.astrologerstore');
        Route::get('/index', [AstrologerHomeController::class, 'index'])->name('front.astrologerindex');
        Route::get('/profileupdate', [FrontendAstrologerController::class, 'AstrologerAccount'])->name('front.profileupdate');
        Route::post('/profileupdate', [FrontendAstrologerController::class, 'updateAstrologer'])->name('front.updateAstrologer');
        Route::post('/delete-account', [FrontendAstrologerController::class, 'deleteAstrologerAccount'])->name('front.astrologerDeleteAccount');
        Route::get('/chat', [ChatController::class, 'astrologerchat'])->name('front.astrologerchat');
        Route::get('/call', [CallController::class, 'astrologercall'])->name('front.astrologercall');
        Route::get('/check-chat-status', [ChatController::class, 'chatStatus'])->name('front.chatStatus');
        Route::get('/check-call-status', [CallController::class, 'callStatus'])->name('front.callStatus');

        Route::get('/'.$professionTitle.'-wallet', [FrontendAstrologerController::class, 'getAstrologerWallet'])->name('front.getAstrologerWallet');
        Route::get('/'.$professionTitle.'-wallet-recharge', [FrontendAstrologerController::class, 'AstrologerWalletRecharge'])->name('front.AstrologerWalletRecharge');
        Route::get('/'.$professionTitle.'-chats', [FrontendAstrologerController::class, 'getAstrologerChat'])->name('front.getAstrologerChat');
        Route::get('/'.$professionTitle.'-calls', [FrontendAstrologerController::class, 'getAstrologerCall'])->name('front.getAstrologerCall');
        Route::get('/'.$professionTitle.'-reports', [FrontendAstrologerController::class, 'getAstrologerReport'])->name('front.getAstrologerReport');
        Route::get('/live-'.$professionTitle, [FrontendAstrologerController::class, 'LiveAstrologers'])->name('front.LiveAstrologers');
        Route::get('/logout', [AstrologerAuthController::class, 'logout'])->name('front.astrologerlogout');

        Route::get('/kundali', [AstrologerHoroscopeController::class, 'getkundali'])->name('front.astrologers.getkundali');
        Route::get('/kundali-matching', [AstrologerHoroscopeController::class, 'kundaliMatch'])->name('front.astrologers.kundaliMatch');
        Route::get('/kundali-match-report', [AstrologerHoroscopeController::class, 'kundaliMatchReport'])->name('front.astrologers.kundaliMatchReport');
        Route::get('/panchang', [AstrologerHoroscopeController::class, 'getPanchang'])->name('front.astrologers.getPanchang');
        Route::get('/dailyhoroscope/{slug}', [AstrologerHoroscopeController::class, 'dailyHoroscope'])->name('front.astrologers.dailyHoroscope');
        Route::get('/horoscope', [AstrologerHoroscopeController::class, 'horoScope'])->name('front.astrologers.horoScope');
        Route::get('aboutus', [AstrologerHoroscopeController::class, 'aboutus'])->name('front.astrologers.aboutus');
        Route::get('privacy-policy', [AstrologerHoroscopeController::class, 'privacyPolicy'])->name('front.astrologers.privacyPolicy');
         Route::get('refund-policy', [AstrologerHoroscopeController::class, 'refundPolicy'])->name('front.astrologers.refundPolicy');
        Route::get('terms-condition', [AstrologerHoroscopeController::class, 'termscondition'])->name('front.astrologers.termscondition');
        Route::get('/blog', [AstrologerHoroscopeController::class, 'getBlog'])->name('front.astrologers.getBlog');
        Route::get('/blog/{slug}', [AstrologerHoroscopeController::class, 'getBlogDetails'])->name('front.astrologers.getBlogDetails');
        Route::get('contact', [AstrologerHoroscopeController::class, 'contactUS'])->name('front.astrologers.contact');
        Route::post('savecontactUS', [AstrologerHoroscopeController::class, 'SavecontactUS'])->name('front.astrologers.store.contact');
        Route::get('followers', [AstrologerHoroscopeController::class, 'followerslist'])->name('front.followerslist');
        Route::get('kundaliReport', [AstrologerHoroscopeController::class, 'kundaliReport'])->name('front.astrologers.kundaliReport');

         Route::get('puja/orders', [PujaController::class, 'PujaLists'])->name('front.pujalist');


        //  Astrologer Puja
        Route::get('puja/list', [AstrologerPujaController::class, 'PujaList'])->name('front.astrologers.puja-list');
        Route::get('puja/create', [AstrologerPujaController::class, 'createPuja'])->name('front.astrologers.create-puja');
        Route::get('puja/edit/{id}', [AstrologerPujaController::class, 'editPuja'])->name('front.astrologers.edit-puja');
        Route::post('puja/store', [AstrologerPujaController::class, 'storePuja'])->name('front.astrologers.store-puja');
        Route::delete('puja/delete/{id}', [AstrologerPujaController::class, 'deletePuja'])->name('front.astrologers.delete-puja');

        // Profile Boost
        Route::get('profile-boost-history', [ProfileBoostController::class, 'history'])->name('front.astrologers.profile-boost-history');
        Route::post('profile-boost-store', [ProfileBoostController::class, 'profileBoostStore'])->name('front.astrologers.profile-boost-store');


});

    Route::post('/'.$professionTitle.'/get-chat-requests', [AstrologerHomeController::class, 'getChatRequests'])->name('astrologer.chat.requests');
    Route::post('/'.$professionTitle.'/get-call-requests', [AstrologerHomeController::class, 'getCallRequests'])->name('astrologer.call.requests');
    Route::post('/'.$professionTitle.'/get-report-requests', [AstrologerHomeController::class, 'getReportRequests'])->name('astrologer.report.requests');


    Route::get('/kundaliReport', [KundaliController::class, 'kundaliReport'])->name('front.kundaliReport');
    Route::get('/kundali-report', [KundaliController::class, 'kundaliReport'])->name('front.kundaliReportSlug');

Route::get('/astro/schedules', [LiveAstroController::class, 'scheduleListweb'])->name('astro.schedules');
Route::post('/schedule/update/{id}', [LiveAstroController::class, 'updateLiveSchedule'])->name('schedule.update')->middleware('astrologer');
Route::post('/schedule/delete/{id}', [LiveAstroController::class, 'deleteLiveSchedule'])->name('schedule.delete')->middleware('astrologer');



    //Puja related routes
    Route::get('puja/category/list', [PujaController::class, 'pujaCategory'])->name('front.pujaCategory');
    Route::get('puja-list/{id}', [PujaController::class, 'pujaList'])->name('front.pujaList');
    Route::get('puja-details/{slug}', [PujaController::class, 'pujaDetails'])->name('front.pujaDetails');

    Route::get('/puja/checkout/{slug}/{id}/{package_id?}', [PujaController::class, 'pujacheckout'])->name('front.pujacheckout');
    Route::post('userPujaOrder/add', [PujaController::class, 'addUserPujaOrder'])->name('front.addUserPujaOrder');

    Route::get('/broadcast/create/{puja_id}', [BroadcastController::class, 'create'])->name('broadcast.create');
    Route::get('/broadcast/view/{roomId}/{userid}', [BroadcastController::class, 'view'])->name('broadcast.view');
    Route::post('/broadcast/endpuja', [BroadcastController::class, 'endPujabyAstrologer'])->name('broadcast.endpuja')->middleware('signed:relative');


    Route::get('puja-update-commission', [BroadcastController::class, 'pujaUpdateCommission'])->name('pujaUpdateCommission');

    Route::post('/store-defaulter-message', [DefaulterMessageController::class, 'storeDefaulterMessage']);
    Route::post('/buy-match-report-pdf', [KundaliController::class, 'buyMatchReportPdf'])->name('front.buyMatchReportPdf');
    Route::post('/buy-single-kundali-pdf', [KundaliController::class, 'buySingleKundaliPdf'])->name('front.buySingleKundaliPdf');
    Route::post('/order-report-plan', [KundaliController::class, 'orderReportPlan'])->name('front.orderReportPlan');


Route::get('/course-details/{id}', [HomeController::class, 'courseDetails'])->name('front.courseDetails');
Route::get('/user-course-list', [HomeController::class, 'userCourseList'])->name('front.userCourseList');
