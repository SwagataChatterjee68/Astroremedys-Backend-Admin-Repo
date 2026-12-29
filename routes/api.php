<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\API\Astrologer\AdsVideoController;
use App\Http\Controllers\API\Astrologer\AdvertisementController;
use App\Http\Controllers\API\Astrologer\AssistantChatController;
use App\Http\Controllers\API\Astrologer\AstroHostController;
use App\Http\Controllers\API\Astrologer\AstrologerAssistantController;
use App\Http\Controllers\API\Astrologer\AstrologerAvailabilityController;
use App\Http\Controllers\API\Astrologer\AstrologerTypeController;
use App\Http\Controllers\API\Astrologer\AstrologerCategoryController;
use App\Http\Controllers\API\Astrologer\AstrologerController;
use App\Http\Controllers\API\Astrologer\AstrologerProductController;
use App\Http\Controllers\API\Astrologer\AstrologerStoryController;
use App\Http\Controllers\API\Astrologer\BlogController;
use App\Http\Controllers\API\Astrologer\LiveAstroController;
use App\Http\Controllers\API\Astrologer\PermissionController;
use App\Http\Controllers\API\Astrologer\SkillController;
use App\Http\Controllers\API\Astrologer\WithDrawController;
use App\Http\Controllers\API\Astrologer\WalletController as AstrologerWalletController;

use App\Http\Controllers\API\User\AppReviewController;
use App\Http\Controllers\API\User\AstromallProductController;
use App\Http\Controllers\API\Astrologer\CourseController;
use App\Http\Controllers\API\User\BannerController;
use App\Http\Controllers\API\User\CallRequestController;
use App\Http\Controllers\API\User\ChatRequestController;
use App\Http\Controllers\API\User\CommissionController;
use App\Http\Controllers\API\User\CommissionTypeController;
use App\Http\Controllers\API\User\CouponController;
use App\Http\Controllers\API\User\CustomerHomeController;
use App\Http\Controllers\API\User\DailyHoroscopeController;
use App\Http\Controllers\API\User\HoroscopePredictionController;
use App\Http\Controllers\API\User\FollowerController;
use App\Http\Controllers\API\User\GiftController;
use App\Http\Controllers\API\User\HelpSupportController;
use App\Http\Controllers\API\User\HelpSupportQuestionController;
use App\Http\Controllers\API\User\HoroController;
use App\Http\Controllers\API\User\KundaliController;
use App\Http\Controllers\API\User\KundaliMatchingController;
use App\Http\Controllers\API\User\LanguageController;
use App\Http\Controllers\API\User\LiveUserController;
use App\Http\Controllers\API\User\MaritalStatusController;
use App\Http\Controllers\API\User\NotificationController;
use App\Http\Controllers\API\User\OrderAddressController;
use App\Http\Controllers\API\User\PaymentController;
use App\Http\Controllers\API\User\ProductCategoryController;
use App\Http\Controllers\API\User\ProductDetailController;
use App\Http\Controllers\API\User\ReportTypeController;
use App\Http\Controllers\API\User\SystemFlagController;
use App\Http\Controllers\API\User\TicketController;
use App\Http\Controllers\API\User\TokenGeneratorController;
use App\Http\Controllers\API\User\UserController;
use App\Http\Controllers\API\User\UserNotificationController;
use App\Http\Controllers\API\User\UserOrderController;
use App\Http\Controllers\API\User\UserReportController;
use App\Http\Controllers\API\User\UserReviewController;
use App\Http\Controllers\API\User\WaitListController;
use Symfony\Component\HttpFoundation\Session\Session;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\User\PujaController;
use App\Http\Controllers\API\User\ExotelController;
use App\Http\Controllers\API\User\ProductRecommendController;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\API\AiAstrologer\ApiAiAstrologerController;
use App\Http\Controllers\API\AiAstrologer\ApiMasterAiChatBotController;
use App\Http\Controllers\API\Astrologer\PujaController as AstrologerPujaController;
use App\Http\Controllers\ApiChatGPTController;
use App\Http\Controllers\API\User\DefaulterMessageController;
use App\Http\Controllers\API\User\PujaRecommendController;
use App\Http\Controllers\API\User\AgoraController;
use App\Http\Controllers\API\User\TrainingVideoController;
use App\Http\Controllers\Admin\SendScheduledNotificationsController;
use App\Http\Controllers\API\SmsWebhookController;


$session = new Session();
$token = $session->get('token');
header('Authorization:Bearer '.$token);
// header('Content-Type:application/json');
header('Accept:application/json');
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
 */

Route::post('/random-call', [CallRequestController::class, 'randomCall'])->middleware('api.auth');
Route::post('random-chat', [ChatRequestController::class, 'addRandomChatRequest'])->middleware('api.auth');
Route::get('/reset-astrofreepaid', [SendScheduledNotificationsController::class, 'resetAstroFreePaid'])->middleware('cron.secret');
Route::post('/astrologer-video', [AstrologerController::class, 'AstrologerVideo'])->middleware('api.auth');
Route::get('/deleteChatCallRequest', [ChatRequestController::class, 'deleteChatCallRequest'])->middleware('cron.secret')->name('api.deleteChatCallRequest');

Route::group(['middleware' => 'api'], function () {
    // Route::get('generate-agora-token', [AgoraController::class, 'generateAgoraToken']);
    Route::post('login', [UserController::class, 'loginUser'])->middleware('throttle:10,1');
    Route::post('user/add', [UserController::class, 'addUser'])->middleware('throttle:10,1');
    // Route::post('getProfile', [UserController::class, 'getProfile']);
Route::post('getProfile', function (\Illuminate\Http\Request $request) {
    Log::info('getProfile route hit');
    Log::info($request->all());

    return app(UserController::class)
        ->getProfile($request);
});
    Route::post('refresh', [UserController::class, 'refreshToken'])->middleware('throttle:30,1');
    Route::post('user/update/{id}', [UserController::class, 'updateUser'])->middleware('api.auth')->name('user.update');
    Route::post('password/reset', [UserController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('userStatus/update/{id}', [UserController::class, 'activeUser']);
    Route::post('user/delete', [UserController::class, 'deleteUser'])->name('api.deleteUser');
    Route::post('user/updateProfile', [UserController::class, 'updateUserProfile'])->middleware('api.auth');
    Route::post('user/updateAppLanguage', [UserController::class, 'updateAppLanguage']);
    Route::post('logout', [UserController::class, 'logout'])->middleware('api.auth');
    Route::post('validateSession', [AstrologerController::class, 'validateSession']);
    Route::post('validateSessionForAstrologer', [AstrologerController::class, 'validateSessionForAstrologer']);
    
    // New File Management Routes
    Route::post('files/upload', [\App\Http\Controllers\API\FileController::class, 'upload']);
    Route::get('files/stream', [\App\Http\Controllers\API\FileController::class, 'streamFile']);

    //================================================================ai-astrologer================================================================
    Route::get('ai-astrologer-list',[ApiAiAstrologerController::class, 'aiAstrologerList'])->name('ai.astrologer.list');
    Route::match(['get', 'post'], 'astro-ai/config', [ApiAiAstrologerController::class, 'getAstroAiConfig'])->name('astro.ai.config');
    Route::match(['get', 'post'], 'ai-chat/config', [ApiAiAstrologerController::class, 'getAstroAiConfig']);
    Route::post('ai-chat-button',[ApiAiAstrologerController::class, 'aiChatButton'])->name('ai.chat.button');
    Route::post('ai-chat/billing-state', [ApiAiAstrologerController::class, 'aiChatBillingState'])->name('ai.chat.billing.state')->middleware('api.auth');
    Route::match(['get', 'post'], 'my-ai-astrologers', [ApiAiAstrologerController::class, 'myAiAstrologers'])->name('ai.chat.my.astrologers')->middleware('api.auth');
    Route::match(['get', 'post'], 'ai-chat/sessions', [ApiAiAstrologerController::class, 'aiChatSessions'])->name('ai.chat.sessions')->middleware('api.auth');
    Route::match(['get', 'post'], 'ai-chat/sessions/{sessionId}/messages', [ApiAiAstrologerController::class, 'aiChatSessionMessages'])->name('ai.chat.session.messages')->middleware('api.auth');
    Route::get('ai-chatting-page',[ApiAiAstrologerController::class, 'aiChattingPage'])->name('ai.chatting.page');
    Route::post('/store-ai-chat-history', [ApiAiAstrologerController::class, 'storeAiChatHistory'])->name('store.ai.chat.history')->middleware('api.auth');

    Route::post('/master-ai-response', [ApiMasterAiChatBotController::class, 'masterAiResponse'])->name('master.ai.response');
    Route::get('check-user-balance-api',[ApiMasterAiChatBotController::class, 'checkUserBalanceApi'])->name('check.user.balance.api');
    Route::get('master-chat-page-api',[ApiMasterAiChatBotController::class, 'masterChatPageApi'])->name('master.chat.page.api');
    Route::post('/store-master-ai-chat-history-api', [ApiMasterAiChatBotController::class, 'storeMasterAiChatHistoryApi'])->name('store.master.ai.chat.history.api');
    Route::post('/ask-master', [ApiChatGPTController::class, 'askMaster'])->name('ask.master');
    Route::post('/ask-chatgpt', [ApiChatGPTController::class, 'ask'])->name('ask.chatgpt');
    Route::post('/ai-chat/intake', [ChatRequestController::class, 'intakeForm'])->name('ai.chat.intake');
    Route::match(['get', 'post'], '/ai-chat/intake/get', [ChatRequestController::class, 'getUserIntakForm'])->name('ai.chat.intake.get');
    Route::get('/ai-chat/intake', [ChatRequestController::class, 'getUserIntakForm']);
    //================================================================ai-astrologer================================================================
});

// Get Otl Response
Route::post('getOtlResponse', [AstrologerController::class, 'getOtlResponse']);


// New For Web
Route::post('getUserdetails', [AstrologerController::class, 'getUserdetails']);
Route::post('getAstrologerdetails', [AstrologerController::class, 'getAstrologerdetails']);



Route::post('getUser', [UserController::class, 'getUsers'])->middleware(['api.auth', 'api.admin']);
Route::post('getUserById', [AstrologerController::class, 'getUserById'])->middleware('api.auth');
Route::post('getUserProfile', [AstrologerController::class, 'getUserProfile'])->middleware('api.auth');
//customer
Route::post('loginAppUser', [UserController::class, 'loginAppUser'])->middleware('throttle:10,1');

// Customer OTP-based login/signup (Step 1: Send OTP, Step 2: Verify OTP & login)
Route::post('customer/sendOtp', [UserController::class, 'sendCustomerOtp'])->middleware('throttle:5,1');
Route::post('customer/verifyOtpAndLogin', [UserController::class, 'verifyCustomerOtpAndLogin'])->middleware('throttle:10,1');
// Phase 2A: exchange a server-verified OTP for a single-use otp_token.
Route::post('otp/verify', [\App\Http\Controllers\API\OtpController::class, 'verify'])->middleware('throttle:10,1');

//Device details
Route::post('deviceDetails', [UserController::class, 'addDeviceDetails'])->middleware(['api.auth', 'throttle:30,1']);

//------------------------------------------------ADMIN API--------------------------------------------------//
//Skill
Route::post('getSkill', [SkillController::class, 'getAppSkills']);
Route::post('activeSkill', [SkillController::class, 'activeSkills']);

Route::post('getGift', [GiftController::class, 'getGifts']);
Route::post('activeGift', [GiftController::class, 'activeGifts']);
Route::post('sendGift', [GiftController::class, 'sendGifts'])->name('api.sendGifts')->middleware('api.auth');

Route::post('getAstrologerCategory', [AstrologerCategoryController::class, 'getAstrologerCategory']);
Route::post('activeAstrologerCategory', [AstrologerCategoryController::class, 'activeAstrologerCategory']);

Route::post('getDegree', [AstrologerController::class, 'getDegree']);
Route::post('getHighestQualification', [AstrologerController::class, 'getHighestQualification']);
Route::post('getMainSourceOfBusiness', [AstrologerController::class, 'getMainSourceOfBusiness']);
Route::post('getTravelCountry', [AstrologerController::class, 'getTravelCountry']);
Route::post('getFulltimeJob', [AstrologerController::class, 'getFulltimeJob']);

//Hororscope sign
Route::post('getHororscopeSign', [HoroController::class, 'getHororscopeSign']);
Route::post('activeHororscopeSign', [HoroController::class, 'activeHororscopeSigns']);

//Product category
Route::post('getproductCategory', [ProductCategoryController::class, 'getProductCategory']);
Route::post('getproductSubCategory', [ProductCategoryController::class, 'getproductSubCategory']);
Route::post('getTopProductCategory', [ProductCategoryController::class, 'gettopthreeproductcategory']);
//Coupon code
Route::post('getCouponcode', [CouponController::class, 'getCouponcode']);

// Promo Code Customer Endpoints (authenticated + rate-limited)
Route::prefix('promo-codes')->middleware(['api.auth', 'throttle:30,1'])->group(function () {
    Route::post('validate', [\App\Http\Controllers\API\User\PromoCodeController::class, 'validateCode']);
    Route::post('remove', [\App\Http\Controllers\API\User\PromoCodeController::class, 'removeCode']);
    Route::get('my-usage', [\App\Http\Controllers\API\User\PromoCodeController::class, 'myUsage']);
    Route::get('available', [\App\Http\Controllers\API\User\PromoCodeController::class, 'availableOffers']);
});

// Promo Code Admin CRUD Endpoints
Route::prefix('admin/promo-codes')->middleware(['api.auth', 'api.admin'])->group(function () {
    Route::get('/', [\App\Http\Controllers\API\Admin\AdminPromoCodeController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\API\Admin\AdminPromoCodeController::class, 'store']);
    Route::get('{id}', [\App\Http\Controllers\API\Admin\AdminPromoCodeController::class, 'show']);
    Route::put('{id}', [\App\Http\Controllers\API\Admin\AdminPromoCodeController::class, 'update']);
    Route::delete('{id}', [\App\Http\Controllers\API\Admin\AdminPromoCodeController::class, 'destroy']);
    Route::patch('{id}/status', [\App\Http\Controllers\API\Admin\AdminPromoCodeController::class, 'toggleStatus']);
    Route::get('{id}/usage', [\App\Http\Controllers\API\Admin\AdminPromoCodeController::class, 'usage']);
});

//Banner
Route::post('getBanner', [BannerController::class, 'getBanner']);
Route::post('getBannerType', [BannerController::class, 'getBannerType']);
//Notification
// Admin-only: identity via api.auth, role 1 enforced by api.admin (do not rely on auth:api).
Route::post('notification/add', [NotificationController::class, 'addNotification'])->middleware(['api.auth', 'api.admin']);
Route::post('notification/update/{id}', [NotificationController::class, 'updateNotification'])->middleware(['api.auth', 'api.admin']);
Route::post('getNotification', [NotificationController::class, 'getNotification']);
Route::post('notificationStatus/update/{id}', [NotificationController::class, 'activeNotification'])->middleware(['api.auth', 'api.admin']);
Route::post('notification/delete', [NotificationController::class, 'deleteNotification'])->middleware(['api.auth', 'api.admin']);
Route::post('notification/send', [NotificationController::class, 'sendNotification'])->middleware(['api.auth', 'api.admin']);
Route::post('getActiveUser', [NotificationController::class, 'getUser'])->middleware(['api.auth', 'api.admin']);
//User notification
Route::post('userNotification/add', [UserNotificationController::class, 'addUserNotification']);
Route::post('userNotification/update/{id}', [UserNotificationController::class, 'updateUserNotification'])->middleware('api.auth');
Route::post('getUserNotification', [UserNotificationController::class, 'getUserNotification'])->name('api.getUserNotification');
Route::post('userNotificationStatus/update/{id}', [UserNotificationController::class, 'activeUserNotification'])->middleware('api.auth');
Route::post('userNotification/deleteUserNotification', [NotificationController::class, 'deleteUserNotification'])->middleware('api.auth');
Route::post('userNotification/deleteAllNotification', [NotificationController::class, 'deleteAllUserNotification'])->name('api.deleteAllUserNotification');
//Permission
Route::post('permission/add', [PermissionController::class, 'addPermission']);
Route::post('permission/update/{id}', [PermissionController::class, 'updatePermission'])->middleware('api.auth');
Route::post('getPermission', [PermissionController::class, 'getPermission'])->middleware('api.auth');
Route::post('permissionStatus/update/{id}', [PermissionController::class, 'activePermission'])->middleware('api.auth');

//Commission type pending
Route::post('getCommissionType', [CommissionTypeController::class, 'getCommissionType']);

//Commission  pending
Route::post('getCommission', [CommissionController::class, 'getCommission']);

//Help and support
Route::post('getHelpSupport', [HelpSupportController::class, 'getHelpSupport']);

//Help and support questions
Route::post('getHelpSupportQuestion', [HelpSupportQuestionController::class, 'getHelpSupportQuestion']);

Route::post('getHelpSupportSubSubCategory', [HelpSupportQuestionController::class, 'getHelpSupportSubSubCategory']);
//Set Discounted Price
Route::post('astrologer/setDiscountPrice', [AstrologerController::class, 'setDiscountPrice'])->middleware('api.auth');

//Astrologer
Route::post('astrologer/add', [AstrologerController::class, 'addAstrologer'])->middleware('throttle:10,1');
Route::post('astrologer/update', [AstrologerController::class, 'updateAstrologer'])->middleware('api.auth');
// Astrologer app, Edit Profile: "Other images" gallery of the logged-in astrologer
Route::post('astrologer/otherImages/get', [\App\Http\Controllers\API\Astrologer\AstrologerOtherImagesController::class, 'get'])->middleware('api.auth');
Route::post('astrologer/otherImages/add', [\App\Http\Controllers\API\Astrologer\AstrologerOtherImagesController::class, 'add'])->middleware('api.auth');
Route::post('astrologer/otherImages/delete', [\App\Http\Controllers\API\Astrologer\AstrologerOtherImagesController::class, 'delete'])->middleware('api.auth');
Route::post('astrologer/heartbeat', [AstrologerController::class, 'heartbeat']);
Route::post('getAstrologer', [AstrologerController::class, 'getAstrologer']);
Route::post('getCounsellor', [AstrologerController::class, 'getCounsellor']);
Route::post('astrologer/delete', [AstrologerController::class, 'deleteAstrologer'])->middleware('api.auth');
Route::post('astrologerVerify/update/{id}', [AstrologerController::class, 'verifyAstrologer'])->middleware('api.auth');
Route::post('getMasterAstrologer', [AstrologerController::class, 'masterAstrologer']);
Route::post('addAstrologerAvailability', [AstrologerAvailabilityController::class, 'addAstrologerAvailability']);
Route::post('updateAstrologerAvailability', [AstrologerAvailabilityController::class, 'updateAstrologerAvailability']);
Route::post('getAstrologerAvailability', [AstrologerAvailabilityController::class, 'getAstrologerAvailability']);
Route::post('astrologerAvailability/get', [AstrologerAvailabilityController::class, 'getAstrologerAvailability']);
Route::post('astrologerAvailability/update', [AstrologerAvailabilityController::class, 'updateAstrologerAvailability']);
Route::post('astrologerAvailability/add', [AstrologerAvailabilityController::class, 'addAstrologerAvailability']);
Route::post('getAstrologerConsultationBookings', [AstrologerController::class, 'getAstrologerConsultationBookings'])->middleware('api.auth');
Route::post('acceptConsultationBooking', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'acceptConsultationBooking'])->middleware('api.auth');
Route::post('rejectConsultationBooking', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'rejectConsultationBooking'])->middleware('api.auth');
Route::post('getIncomingScheduledCalls', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getIncomingScheduledCalls'])->middleware('api.auth');
Route::post('acceptScheduledCall', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'acceptScheduledCall'])->middleware('api.auth');
Route::post('rejectScheduledCall', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'rejectScheduledCall'])->middleware('api.auth');

//Astrologer Type
Route::post('getAstrologerType', [AstrologerTypeController::class, 'getAstrologerType']);
Route::post('astrologerType/add', [AstrologerTypeController::class, 'addAstrologerType'])->middleware('api.auth');
Route::post('astrologerType/update', [AstrologerTypeController::class, 'updateAstrologerType'])->middleware('api.auth');
Route::post('checkContactNoExist', [AstrologerController::class, 'checkContactNoExist'])->middleware('throttle:20,1');
// Route::post('checkContactNoExistForUser', [AstrologerController::class, 'checkContactNoExistForUser']);
Route::post('checkContactNoExistForUser', [AstrologerController::class, 'checkContactNoExistForUser'])->name('api.checkContactAndSendOTP')->middleware('throttle:20,1');
Route::post('sendOtpMobileEmail', [AstrologerController::class, 'sendOtpMobileEmail'])->name('api.sendOtpMobileEmail')->middleware('throttle:5,1');
Route::post('resendOtp', [AstrologerController::class, 'resendOtp'])->name('api.resendOtp')->middleware('throttle:5,1');
Route::post('checkemailContactExist', [AstrologerController::class, 'checkemailContactExist'])->name('api.checkemailContactExist')->middleware('throttle:20,1');
Route::post('getAdminAstrologer', [AstrologerController::class, 'getAstrologerForAdmin'])->middleware('api.auth');
Route::post('getAstrologerById', [AstrologerController::class, 'getAstrologerById']);
Route::post('searchAstro', [AstrologerController::class, 'searchAstro']);
Route::post('getAstrologerForCustomer', [AstrologerController::class, 'getAstrologerForCustomer']);
Route::post('reportBlockAstrologer', [AstrologerController::class, 'reportblockAstrologer'])->name('api.reportBlockAstrologer');
Route::post('unBlockAstrologer', [AstrologerController::class, 'unblockAstrologer'])->name('api.unblockAstrologer');
Route::post('getBlockAstrologer', [AstrologerController::class, 'getBlockAstrologer']);
Route::post('addStatus', [ChatRequestController::class, 'addChatStatus'])->name('api.addChatStatus');
Route::post('addCallStatus', [CallRequestController::class, 'addCallStatus'])->name('api.addCallStatus');
Route::post('getAstrologerByIdForAdmin', [AstrologerController::class, 'getAstrologerByIdForAdmin'])->middleware('api.auth');
//Blog
Route::post('getBlog', [BlogController::class, 'getBlog']);
Route::post('getAppBlog', [BlogController::class, 'getAppBlog']);
Route::post('activeBlogs', [BlogController::class, 'activeBlogs']);
Route::post('addBlogReader', [BlogController::class, 'addBlogReader']);
Route::post('getBlogById', [BlogController::class, 'blogShow']);
//Astromall product
Route::post('getAstromallProduct', [AstromallProductController::class, 'getAstromallProductForApp']);
Route::post('getAstromallProductById', [AstromallProductController::class, 'getAstromallProductById']);
Route::post('getRemedyDashboardData', [AstromallProductController::class, 'getRemedyDashboardData']);
Route::post('searchAstromallProductCategory', [AstromallProductController::class, 'searchInProductCategory']);
//Ads banner

//Ads video
Route::post('getAdsVideo', [AdsVideoController::class, 'getAdsVideo']);

//Astrologer advertisement
Route::post('getAdvertisement', [AdvertisementController::class, 'getAdvertisement']);

//Ticket
Route::post('ticket/add', [TicketController::class, 'addTicket']);
Route::post('ticket/update/{id}', [TicketController::class, 'updateTicket']);
Route::post('getTicket', [TicketController::class, 'getTicket'])->middleware('api.auth');
Route::post('ticketStatus/update/{id}', [TicketController::class, 'activeTicket'])->middleware('api.auth');
Route::post('ticket/deleteAll', [TicketController::class, 'deleteAllTicket']);
Route::post('ticket/addReview', [TicketController::class, 'addTicketReview']);
Route::post('ticket/getReview', [TicketController::class, 'getTicketReview']);
Route::post('ticket/updateReview', [TicketController::class, 'updateTicketReview']);
Route::post('ticket/closeTicket', [TicketController::class, 'closeTicket'])->middleware('api.auth');
Route::post('ticket/delete', [TicketController::class, 'deleteTicket']);
Route::post('ticket/restart', [TicketController::class, 'restartTicket']);
Route::post('ticket/pause', [TicketController::class, 'pauseTicket'])->middleware('api.auth');
Route::post('checkOpenTicket', [TicketController::class, 'checkOpenTicket']);
Route::post('updateTicketStatus', [TicketController::class, 'updateTicketStatus'])->middleware('api.auth');
//Product details
Route::post('productDetails/add', [ProductDetailController::class, 'addProductDetails'])->middleware('api.auth');
Route::post('productDetails/update/{id}', [ProductDetailController::class, 'updateProductDetails'])->middleware('api.auth');
Route::post('getProductDetails', [ProductDetailController::class, 'getProductDetails']);
Route::post('productDetailsStatus/update/{id}', [ProductDetailController::class, 'activeProductDetails'])->middleware('api.auth');

//------------------------------------------------CUSTOMER API--------------------------------------------------//

// Consultation Booking
Route::post('getConsultationServices', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getConsultationServices']);
Route::post('getAllConsultationServices', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getAllConsultationServices']);
Route::post('getAstrologerTimeSlots', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getAstrologerTimeSlots']);
Route::post('reserveAppointmentSlot', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'reserveAppointmentSlot']);
Route::post('createRazorpayOrder', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'createRazorpayOrder']);
Route::post('createRazorpayOrderForReport', [\App\Http\Controllers\API\User\UserReportController::class, 'createRazorpayOrderForReport']);
Route::post('createRazorpayOrderForPuja', [\App\Http\Controllers\API\User\PujaController::class, 'createRazorpayOrderForPuja']);
Route::post('bookConsultation', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'bookConsultation']);
Route::post('getAstrologersByConsultationService', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getAstrologersByConsultationService']);
Route::post('respondAppointment', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'respondAppointment'])->middleware('api.auth');
Route::post('practitionerAcceptAppointment', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'practitionerAcceptAppointment'])->middleware('api.auth');
Route::post('practitionerRejectAppointment', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'practitionerRejectAppointment'])->middleware('api.auth');
Route::post('getPractitionerAppointments', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getPractitionerAppointments']);
Route::match(['get', 'post'], 'getCustomerAppointments', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getCustomerAppointments']);
Route::match(['get', 'post'], 'getUserAppointments', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getCustomerAppointments']);
Route::match(['get', 'post'], 'getMyAppointments', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getCustomerAppointments']);
Route::match(['get', 'post'], 'getMyConsultationBookings', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getCustomerAppointments']);
Route::match(['get', 'post'], 'getUserConsultationBookings', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getCustomerAppointments']);
Route::match(['get', 'post'], 'getCustomerConsultationBookings', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getCustomerAppointments']);
Route::match(['get', 'post'], 'getMyConsultations', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getCustomerAppointments']);
Route::match(['get', 'post'], 'getConsultationBookings', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getCustomerAppointments']);
Route::post('rescheduleAppointment', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'rescheduleAppointment']);
Route::post('getAppointmentDetails', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getAppointmentDetails']);
Route::match(['get', 'post'], 'getSessionAvailability', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getSessionAvailability']);
Route::post('initiateScheduledSession', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'initiateScheduledSession']);
Route::match(['get', 'post'], 'getIncomingScheduledCalls', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getIncomingScheduledCalls'])->middleware('api.auth');
Route::match(['get', 'post'], 'getScheduledCallDetails', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'getScheduledCallDetails'])->middleware('api.auth');
Route::post('acceptScheduledCall', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'acceptScheduledCall'])->middleware('api.auth');
Route::post('rejectScheduledCall', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'rejectScheduledCall'])->middleware('api.auth');
Route::post('joinScheduledSession', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'joinScheduledSession']);
Route::post('endScheduledSession', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'endScheduledSession']);
// Ordinary disconnect (call dropped / app closed): session stays active and rejoinable until the slot end.
Route::post('leaveScheduledSession', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'leaveScheduledSession']);
Route::post('startAppointmentSession', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'startAppointmentSession']);
Route::post('startConsultationSession', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'startAppointmentSession']);
Route::post('joinAppointmentSession', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'joinScheduledSession']);
Route::post('joinConsultationSession', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'joinScheduledSession']);
Route::post('joinVideoSession', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'joinScheduledSession']);
Route::post('joinCallSession', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'joinScheduledSession']);
Route::post('completeAppointmentSession', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'completeAppointmentSession']);
Route::post('completeConsultationSession', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'completeAppointmentSession']);
Route::post('cancelAppointment', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'cancelAppointment']);
Route::post('cancelConsultationBooking', [\App\Http\Controllers\API\User\ConsultationBookingController::class, 'cancelAppointment']);
Route::post('agora/webhook', [\App\Http\Controllers\API\AgoraWebhookController::class, 'handleWebhook']);
Route::post('agora/channel-event', [\App\Http\Controllers\API\AgoraWebhookController::class, 'handleWebhook']);

Route::post('/call/initiate', [AgoraController::class, 'initiate']);
Route::post('/call/accept/{id}', [AgoraController::class, 'accept'])->middleware('api.auth');
Route::post('/call/end/{id}', [AgoraController::class, 'end'])->middleware('api.auth');
Route::post('/call/reject/{id}', [AgoraController::class, 'reject'])->middleware('api.auth');
Route::post('/call/check-incoming', [AgoraController::class, 'checkIncoming'])->middleware('api.auth');

Route::post('kundali/addnew', [KundaliController::class, 'addKundaliNew'])->name('api.addKundaliNew')->middleware('api.auth');
Route::post('kundali/getKundaliReport', [KundaliMatchingController::class, 'getKundaliReport'])->name('api.getKundaliReport')->middleware('api.auth');

//get Report /Remedys PDF
Route::post('/get-kundali-report-pdf', [KundaliController::class, 'generateFullKundaliPdf'])->middleware(['api.auth', 'kundali.owner']);
Route::post('/my-kundali-pdfs', [KundaliController::class, 'myKundaliPdfs'])->middleware('api.auth');
Route::post('/get-kundali-pdf', [KundaliController::class, 'getGenerateFullKundaliPdf'])->middleware(['api.auth', 'kundali.owner']);

//Kundali
Route::post('kundali/add', [KundaliController::class, 'addKundali'])->name('api.addKundali')->middleware('api.auth');
Route::post('kundali/update/{id}', [KundaliController::class, 'updateKundali'])->middleware('api.auth');
Route::post('pdf/price', [KundaliController::class, 'getKundaliPrice']);
Route::post('getkundali', [KundaliController::class, 'getKundalis'])->middleware('api.auth');
Route::post('kundali/delete', [KundaliController::class, 'deleteKundali'])->name('api.deleteKundali');
Route::post('kundali/get/{id}', [KundaliController::class, 'getKundali'])->middleware(['api.auth', 'kundali.owner']);
Route::post('kundali/show/{id}', [KundaliController::class, 'kundaliShow'])->middleware(['api.auth', 'kundali.owner']);
Route::post('kundali/removeFromTrackPlanet', [KundaliController::class, 'removeFromTrackPlanet']);
Route::post('kundali/addForTrackPlanet', [KundaliController::class, 'addForTrackPlanet']);
Route::post('kundali/getForTrackPlanet', [KundaliController::class, 'getForTrackPlanet']);
Route::post('get/panchang', [KundaliController::class, 'getPanchang'])->middleware('throttle:30,1');
//Order address
Route::post('orderAddress/add', [OrderAddressController::class, 'addOrderAddress'])->name('api.addOrderAddress');
Route::post('orderAddress/update/{id}', [OrderAddressController::class, 'updateOrderAddress'])->middleware('api.auth');
Route::post('orderAddress/select/{id}', [OrderAddressController::class, 'selectOrderAddress'])->middleware('api.auth');
Route::post('getOrderAddress', [OrderAddressController::class, 'getOrderAddress'])->middleware('api.auth');

//Home screen
Route::post('getCustomerHome', [CustomerHomeController::class, 'getCustomerHome']);
Route::post('getReikiServices', [\App\Http\Controllers\API\User\ReikiServiceApiController::class, 'getReikiServices']);
Route::post('getAstrologersForReikiService', [\App\Http\Controllers\API\User\ReikiServiceApiController::class, 'getAstrologersForReikiService']);
Route::delete('/appointment/delete', [CustomerHomeController::class, 'deleteAppointmentApi']);


//Blog

//Kundali matching
Route::match(['get', 'post'], 'KundaliMatching/add', [KundaliMatchingController::class, 'addKundaliMatching'])->middleware('api.auth');
Route::match(['get', 'post'], 'KundaliMatching/report', [KundaliMatchingController::class, 'getMatchReport'])->middleware('api.auth');
Route::match(['get', 'post'], 'KundaliMatching/pdf/price', [KundaliMatchingController::class, 'getMatchingPdfPrice'])->middleware('api.auth');
Route::post('KundaliMatching/pdf', [KundaliMatchingController::class, 'generateMatchingPdf'])->middleware('api.auth');
Route::post('my-kundali-matching-pdfs', [KundaliMatchingController::class, 'myMatchingPdfs'])->middleware('api.auth');
Route::post('my-kundali-matchings', [KundaliMatchingController::class, 'myMatchings'])->middleware('api.auth');
Route::post('my-kundali-matchings/delete', [KundaliMatchingController::class, 'deleteMyMatching'])->middleware('api.auth');
Route::post('get-kundali-matching-report-pdf', [KundaliMatchingController::class, 'generateMatchingPdf'])->middleware('api.auth');
Route::get('KundaliMatching/nakshatra-options', [KundaliMatchingController::class, 'nakshatraOptions']);
Route::post('getKundaliReportById', [KundaliController::class, 'getKundaliReportById'])->name('api.getKundaliReportById')->middleware('api.auth');

//Language
Route::post('getLanguage', [LanguageController::class, 'getLanguages']);

//review
Route::post('userReview/add', [UserReviewController::class, 'addUserReview'])->name('api.addUserReview');
Route::post('userReview/update/{id}', [UserReviewController::class, 'updateUserReview']);
Route::post('getUserReview', [UserReviewController::class, 'getUserReview']);
Route::post('userReview/delete/{id}', [UserReviewController::class, 'deleteUserReview'])->middleware('api.auth');
Route::post('appReview/get', [AppReviewController::class, 'getAppReview']);
Route::post('appReview/add', [AppReviewController::class, 'addAppReview']);
Route::post('getAstrologerUserReview', [UserReviewController::class, 'getAstrologerUserReview'])->name('api.getAstrologerUserReview');
Route::post('getUserHistoryReview', [UserReviewController::class, 'getUserHistoryReview'])->middleware('api.auth');
Route::post('userReview/reply', [UserReviewController::class, 'replyAstrologerReview']);
Route::post('blockUserReview', [UserReviewController::class, 'blockUserReview']);
Route::post('getBlockUserReview', [UserReviewController::class, 'getBlockReview']);
Route::post('getUserReviewForAdmin', [UserReviewController::class, 'getAstrologerUserReviewForAdmin'])->middleware(['api.auth', 'api.admin']);

//Follower
Route::post('follower/add', [FollowerController::class, 'addFollowing'])->name('api.addFollowing');
Route::post('follower/update', [FollowerController::class, 'updateFollowing'])->name('api.updateFollowing');
Route::post('getFollower', [FollowerController::class, 'getFollowing']);
Route::post('getAstrologerFollower', [FollowerController::class, 'getFollower']);

//User report
Route::post('userReport/add', [UserReportController::class, 'addReport'])->name('api.addReport');
Route::post('getUserReport', [UserReportController::class, 'getUserReportRequest'])->name('api.getUserReport');
Route::post('myReports', [UserReportController::class, 'getUserReports'])->name('api.myReports');
Route::post('userReport/update/{id}', [UserReportController::class, 'updateUserReport']);
Route::post('getUserReportRequestById/{id?}', [UserReportController::class, 'getUserReportRequestById']);


//Marital status
Route::post('getMaritalStatus', [MaritalStatusController::class, 'getMaritalStatus']);

//Report type
Route::post('getReportType', [ReportTypeController::class, 'getReportTypes']);

//Static Report Products (Paid PDFs)
Route::post('getReportProducts', [App\Http\Controllers\API\User\ReportProductApiController::class, 'getReportProducts']);
Route::post('getReportPlans', [App\Http\Controllers\Admin\ReportPlanController::class, 'getReportPlansApi']);
Route::post('purchaseReport', [App\Http\Controllers\API\User\ReportProductApiController::class, 'purchaseReport']);
Route::post('downloadReport', [App\Http\Controllers\API\User\ReportProductApiController::class, 'downloadReport']);
//------------------------------------------------ASTROLOGER API--------------------------------------------------//

//Login
Route::post('loginAppAstrologer', [AstrologerController::class, 'loginAstrologer']);

//Astrologer assistant
Route::post('astrologerAssistant/add', [AstrologerAssistantController::class, 'addAstrologerAssistant']);
Route::post('astrologerAssistant/update', [AstrologerAssistantController::class, 'updateAstrologerAssistant']);
Route::post('getAstrologerAssistant', [AstrologerAssistantController::class, 'getAstrologerAssistant']);
Route::post('astrologerAssistant/delete', [AstrologerAssistantController::class, 'deleteAstrologerAssistant'])->middleware('api.auth');
Route::post('astrologerAssistant/block', [AstrologerAssistantController::class, 'blockAstrologerAssistant']);
Route::post('astrologerAssistant/unBlock', [AstrologerAssistantController::class, 'unblockAstrologerAssistant']);
//Astrologer available
Route::post('astrologerAvailable/add', [AstrologerAvailabilityController::class, 'addAstrologerAvailable']);

//Astrologer Product
Route::post('astrologerProduct/get', [AstrologerProductController::class, 'getAstrologerForProduct']);

//chatRequest
Route::post('chatcallrequest/deleteauto', [ChatRequestController::class, 'rejectChatCallAutomatic'])->middleware('api.auth');
Route::post('chatRequest/add', [ChatRequestController::class, 'addChatRequest'])->name('api.addChatRequest');
Route::post('chatRequest/get', [ChatRequestController::class, 'getChatRequest']);
Route::post('chatRequest/reject', [ChatRequestController::class, 'rejectChatRequest'])->name('api.rejectChatRequest');
Route::post('chatRequest/removeFromWaitList', [ChatRequestController::class, 'removeFromWaitlist']);
Route::post('chatRequest/accept', [ChatRequestController::class, 'acceptChatRequest'])->name('api.acceptChatRequest')->middleware('api.auth');
Route::post('chatRequest/storeToken', [ChatRequestController::class, 'storeToken']);
Route::post('chatRequest/storeChatId', [ChatRequestController::class, 'insertChatRequest'])->name('api.insertChatRequest');
Route::post('chatRequest/endChat', [ChatRequestController::class, 'endChatRequest'])->name('api.endChatRequest');
Route::post('chatRequest/acceptChatRequest', [ChatRequestController::class, 'acceptChatRequestFromCustomer'])->name('api.acceptChatRequestFromCustomer');
Route::post('chatRequest/rejectChatRequest', [ChatRequestController::class, 'rejectChatRequestFromCustomer'])->name('api.rejectChatRequestFromCustomer');
Route::post('chatRequest/endLiveChat', [ChatRequestController::class, 'endLiveChatrequest']);
Route::post('chatRequest/addIntakeForm', [ChatRequestController::class, 'intakeForm'])->name('api.intakeForm');
Route::post('chatRequest/getIntakeForm', [ChatRequestController::class, 'getUserIntakForm'])->name('api.getUserIntakForm');
Route::post('chatRequest/getChatMessages', [ChatRequestController::class, 'getChatMessages'])->name('api.getChatMessages')->middleware('api.auth');
Route::post('chatRequest/billingState', [ChatRequestController::class, 'billingState'])->name('api.chatBillingState')->middleware(['api.auth', 'throttle:60,1']);
Route::post('checkChatSessionAvailable', [ChatRequestController::class, 'checkChatSessionTaken'])->name('api.checkChatSessionTaken');
Route::post('checkCallSessionAvailable', [ChatRequestController::class, 'checkCallSessionTaken'])->name('api.checkCallSessionTaken');
Route::post('checkFreeSessionAvailable', [ChatRequestController::class, 'checkFreeSessionAvailable']);

// For toptup
Route::post('updatechatMinute', [ChatRequestController::class, 'updatechatMinute'])->name('api.updatechatMinute')->middleware('api.auth');
Route::post('getcurrentDuration', [ChatRequestController::class, 'getcurrentDuration'])->name('api.getcurrentDuration')->middleware('api.auth');

// For Call Topup
Route::post('updatecallMinute', [CallRequestController::class, 'updateCallMinute'])->name('api.updatecallMinute')->middleware('api.auth');
Route::post('getcurrentCallDuration', [CallRequestController::class, 'getcurrentCallDuration'])->name('api.getcurrentCallDuration')->middleware('api.auth');

//callRequest
Route::post('callRequest/add', [CallRequestController::class, 'addCallRequest'])->name('api.addCallRequest');
Route::post('callRequest/get', [CallRequestController::class, 'getCallRequest'])->middleware('api.auth');
Route::post('callRequest/reject', [CallRequestController::class, 'rejectCallRequest'])->name('api.rejectCallRequest');
Route::post('callRequest/removeFromWaitList', [CallRequestController::class, 'removeFromWaitlist']);
Route::post('callRequest/accept', [CallRequestController::class, 'acceptCallRequest'])->name('api.acceptCallRequest');
Route::post('callRequest/storeToken', [CallRequestController::class, 'storeToken'])->name('api.storeToken')->middleware('api.auth');
Route::post('callRequest/end', [CallRequestController::class, 'endCall'])->name('api.endCall')->middleware('api.auth');
Route::post('callRequest/acceptCallRequest', [CallRequestController::class, 'acceptCallRequestFromCustomer'])->name('api.acceptCallRequestFromCustomer');
Route::post('callRequest/rejectCallRequest', [CallRequestController::class, 'rejectCallRequestFromCustomer'])->name('api.rejectCallRequestFromCustomer');
Route::post('storeCallRecording', [CallRequestController::class, 'storeCallRecording'])->middleware('api.auth');
Route::post('getCallById', [CallRequestController::class, 'getCallById'])->middleware('api.auth');
Route::post('callRequest/billingStatus', [CallRequestController::class, 'billingStatus'])->middleware('api.auth');
Route::post('callRequest/status', [CallRequestController::class, 'billingStatus'])->middleware('api.auth');
//userOrder
Route::post('userOrder/add', [UserOrderController::class, 'addUserOrder'])->name('api.addUserOrder');
Route::post('userOrder/cancel', [UserOrderController::class, 'cancelOrder'])->name('api.cancelOrder');
//withdrawlRequest
Route::post('withdrawlrequest/add', [WithDrawController::class, 'sendWithdrawRequest'])->name('api.sendWithdrawRequest')->middleware('api.auth');
Route::post('withdrawlrequest/get', [WithDrawController::class, 'getWithdrawRequest'])->middleware('api.auth');
Route::post('withdrawlrequest/update', [WithDrawController::class, 'updateWithdrawRequest'])->name('api.updateWithdrawRequest')->middleware('api.auth');
Route::post('withdrawlrequest/releaseAmount', [WithDrawController::class, 'releaseAmount'])->middleware('api.auth');
Route::post('getAstrologerWallet', [AstrologerWalletController::class, 'getAstrologerWallet'])->middleware('api.auth');
Route::post('getTotalAstrologerWallet', [AstrologerWalletController::class, 'getTotalAstrologerWallet'])->middleware('api.auth');

Route::post('addpayment', [PaymentController::class, 'addPayment'])->name('user.addpayment');
Route::post('getRechargeAmount', [PaymentController::class, 'getRechargeAmount']);

Route::middleware('api.auth')->group(function () {
    Route::get('wallet/summary', [\App\Http\Controllers\API\User\CashbackCustomerController::class, 'walletSummary']);
    Route::get('wallet/history', [\App\Http\Controllers\API\User\CashbackCustomerController::class, 'walletHistory']);
    Route::post('checkout/breakdown', [\App\Http\Controllers\API\User\CashbackCustomerController::class, 'checkoutBreakdown']);
    Route::get('cashback/history', [\App\Http\Controllers\API\User\CashbackCustomerController::class, 'cashbackHistory']);
    Route::get('cashback/booking-status', [\App\Http\Controllers\API\User\CashbackCustomerController::class, 'bookingCashbackStatus']);
});

// withdraw method
Route::post('withdrawlmethod/get', [WithDrawController::class, 'getWithdrawMethod']); // public: static list of withdraw method names (app calls it without a token)
//liveAstro
Route::post('liveAstrologer/add', [LiveAstroController::class, 'addLiveAstrologer'])->name('api.addLiveAstrologer');
Route::post('liveAstrologer/get', [LiveAstroController::class, 'getLiveAstrologer']);
Route::post('liveAstrologer/endSession', [LiveAstroController::class, 'endLiveSession'])->name('api.endLiveSession')->middleware('api.auth');
Route::post('liveAstrologer/livechattoken', [LiveAstroController::class, 'addLiveChatToken']);
Route::post('liveAstrologer/getToken', [LiveAstroController::class, 'getToken'])->middleware('api.auth');
Route::post('liveAstrologer/getUpcomingAstrologer', [LiveAstroController::class, 'getUpcomingAstrologer']);
Route::post('searchLiveAstro', [LiveAstroController::class, 'searchLiveAstrologer']);
Route::post('/schedule-live', [LiveAstroController::class, 'addLiveSchedule'])->name('scheduleLive.store');
Route::get('/scheduleLive/list', [LiveAstroController::class, 'scheduleList'])->name('scheduleLive.list');
Route::post('/schedule/delete', [LiveAstroController::class, 'scheduleDelete'])->name('schedule.delete');


Route::post('userReminder', [LiveAstroController::class, 'userReminder']);
Route::post('/addLiveScheduleweb', [LiveAstroController::class, 'addLiveScheduleweb'])->name('addLiveScheduleweb')->middleware('api.auth');
Route::post('liveAstrologerWeb/add', [LiveAstroController::class, 'addLiveAstrologerWeb'])->name('api.addLiveAstrologerWeb')->middleware('api.auth');
Route::post('sendNotificationForliveAstro', [LiveAstroController::class, 'sendNotificationForliveAstro'])->name('api.sendNotificationForliveAstro')->middleware('api.auth');

//astrohost
Route::post('getAstrohost', [AstroHostController::class, 'getAstrohost']);
Route::post('addAstrohost', [AstroHostController::class, 'addAstrohost']);

//waitlist

Route::post('waitlist/add', [WaitListController::class, 'addWaitList'])->middleware('api.auth');
Route::post('waitlist/get', [WaitListController::class, 'getWaitList']); // auth checked in controller (app calls it without a token during Go Live)
Route::post('waitlist/delete', [WaitListController::class, 'deleteFromWaitList'])->middleware('api.auth');
Route::post('waitlist/updateStatus', [WaitListController::class, 'editWaitList'])->middleware('api.auth');

//systemflag
Route::post('getSystemFlag', [SystemFlagController::class, 'getSystemFlag']);
Route::post('getSubCategory', [SystemFlagController::class, 'getSubCategory']);
Route::post('getAppLanguage', [SystemFlagController::class, 'getAppLanguage']);
//report

//liveUser
Route::post('addLiveUser', [LiveUserController::class, 'addLiveUser']);
Route::post('getLiveUser', [LiveUserController::class, 'getLiveUser'])->name('api.getLiveUser');
Route::post('deleteLiveUser', [LiveUserController::class, 'deleteLiveUser']);

//userreprot
Route::post('userreport/add', [UserReportController::class, 'addUserReportFile'])->name('api.addUserReportFile')->middleware('api.auth');
Route::post('savetoken', [ChatRequestController::class, 'saveToken'])->middleware('api.auth');

//assistantChat
Route::post('getAssistantChatId', [AssistantChatController::class, 'getAssistantChat']);
Route::post('getAssistantChatHistory', [AssistantChatController::class, 'getAssistantChatHistory']);
Route::post('getCustomerPaidSession', [AssistantChatController::class, 'customerPaidSession']);
Route::post('getAssistantChatRequest', [AssistantChatController::class, 'getAssistantChatRequest']);
Route::post('deleteAssistantChat', [AssistantChatController::class, 'deleteAssistantChat']);
//dailyHoroscope
Route::post('getDailyHoroscope', [DailyHoroscopeController::class, 'getDailyHoroscope']);
Route::post('horoscope/daily', [HoroscopePredictionController::class, 'daily'])->middleware('throttle:60,1');
Route::post('horoscope/weekly', [HoroscopePredictionController::class, 'weekly'])->middleware('throttle:60,1');
Route::post('horoscope/monthly', [HoroscopePredictionController::class, 'monthly'])->middleware('throttle:60,1');
Route::post('horoscope/yearly', [HoroscopePredictionController::class, 'yearly'])->middleware('throttle:60,1');
Route::post('getDailyHoroscopeInsightForAdmin', [DailyHoroscopeController::class, 'getDailyHoroscopeInsightForAdmin'])->middleware('api.auth');
Route::post('getHoroscope', [DailyHoroscopeController::class, 'getHoroscope']);
// Route::post('generateToken', [TokenGeneratorController::class, 'generateToken']); //old Method
Route::post('generateToken', [TokenGeneratorController::class, 'generateRtmToken'])->middleware('api.auth');
Route::post('generateRtcToken', [TokenGeneratorController::class, 'generateRtcToken'])->name('api.generateRtcToken')->middleware('api.auth');
Route::post('addHoroscopeFeedback', [DailyHoroscopeController::class, 'addHoroscopeFeedback']);
//cDemo

// pages
Route::post('privacy-policy', [DashboardController::class, 'privacyPolicy'])->name('privacyPolicy');
Route::post('tnc', [DashboardController::class, 'termscond'])->name('termscond');


// Astrologer Stories
Route::post('addStory', [AstrologerStoryController::class, 'addStory'])->name('api.addStory');
Route::post('getStory', [AstrologerStoryController::class, 'getStory'])->name('api.getStory');
Route::post('deleteStory', [AstrologerStoryController::class, 'deleteStory'])->name('api.deleteStory')->middleware('api.auth');

// view Count
Route::post('clickStory', [AstrologerStoryController::class, 'clickStory'])->name('clickStory');
Route::post('getAstrologerStory', [AstrologerStoryController::class, 'getAstrologerStory'])->name('getAstrologerStory');


// Kundali Related Api
Route::post('kundali/details', [KundaliController::class, 'getKundaliDetails'])->name('api.getKundaliDetails')->middleware(['api.auth', 'kundali.owner', 'throttle:30,1']);
Route::post('kundali/basic', [KundaliController::class, 'getBasicKundali'])->name('api.getBasicKundali')->middleware(['api.auth', 'kundali.owner', 'throttle:30,1']);
Route::post('kundali/chart', [KundaliController::class, 'getChartKundali'])->name('api.getChartKundali')->middleware(['api.auth', 'kundali.owner', 'throttle:30,1']);
Route::post('kundali/astakvarga', [KundaliController::class, 'getAstakvargaKundali'])->name('api.getAstakvargaKundali')->middleware(['api.auth', 'kundali.owner', 'throttle:30,1']);
Route::post('kundali/ascendant-report', [KundaliController::class, 'getAscendantKundali'])->name('api.getAscendantKundali')->middleware(['api.auth', 'kundali.owner', 'throttle:30,1']);
Route::post('kundali/planet-report', [KundaliController::class, 'getPlanetKundali'])->name('api.getPlanetKundali')->middleware(['api.auth', 'kundali.owner', 'throttle:30,1']);
Route::match(['get', 'post'], 'kundali/dasha', [KundaliController::class, 'getDashaKundali'])->name('api.getDashaKundali')->middleware(['api.auth', 'kundali.owner', 'throttle:30,1']);
Route::match(['get', 'post'], 'kundali/dasha/{view}', [KundaliController::class, 'getDashaKundali'])
    ->whereIn('view', ['current', 'specific', 'full', 'antardasha', 'paryantardasha', 'shookshamadasha', 'pranadasha'])
    ->name('api.getDashaView')
    ->middleware(['api.auth', 'kundali.owner', 'throttle:30,1']);
Route::post('kundali/dosha', [KundaliController::class, 'getDoshaKundali'])->name('api.getDoshaKundali')->middleware(['api.auth', 'kundali.owner', 'throttle:30,1']);
Route::post('kundali/friendship', [KundaliController::class, 'getFriendshipKundali'])->name('api.getFriendshipKundali')->middleware(['api.auth', 'kundali.owner', 'throttle:30,1']);

    Route::post('getPujaCategory', [PujaController::class, 'getPujaCategory']);
    Route::post('getPujaSubCategory', [PujaController::class, 'getPujaSubCategory']);
    Route::post('getPujaList', [PujaController::class, 'getPujaList']);
    Route::post('getPujaDetails', [PujaController::class, 'getPujaDeatails']);
    Route::post('getPujafaq', [PujaController::class, 'getPujafaq']);
    Route::post('placedPujaOrder', [PujaController::class, 'placedPujaOrder']);
    Route::post('verifyPujaPayment', [PujaController::class, 'verifyPujaPayment']);
    Route::post('getProfileboost', [PujaController::class, 'getProfileboost']);
    Route::post('boostProfile', [PujaController::class, 'boostProfile']);
    Route::post('Profileboosthistory', [PujaController::class, 'Profileboosthistory']);
    // Customer clicks BOOK NOW on a puja → returns list of astrologers for that puja
    Route::post('getAstrologersForPuja', [PujaController::class, 'getAstrologersForPuja']);
    Route::post('getPujaTimeSlots', [PujaController::class, 'getPujaTimeSlots']);
    Route::post('reservePujaSlot', [PujaController::class, 'reservePujaSlot']);


// Exotel Related Api
Route::post('connectCall', [ExotelController::class, 'connectCall'])->middleware('api.auth');
Route::post('StatusCallback/{callId?}', [ExotelController::class, 'StatusCallback']);

// Product Recommend
Route::post('addProductRecommend', [ProductRecommendController::class, 'addProductRecommend'])->name("api.addProductRecommend")->middleware('astrologer');
Route::post('getProductRecommend', [ProductRecommendController::class, 'getProductRecommend'])->middleware('api.auth');

    // Puja Recommend
    Route::post('addPujaRecommend', [PujaRecommendController::class, 'addPujaRecommend'])->name("api.addPujaRecommend")->middleware('astrologer');
    Route::post('getPujaRecommend', [PujaRecommendController::class, 'getPujaRecommend'])->middleware('api.auth');

    Route::post('getPujaRefund', [PujaController::class, 'getPujaRefund'])->name('getPujaRefund')->middleware('api.auth');
    Route::post('getMyPujaBookings', [PujaController::class, 'getMyPujaBookings'])->middleware('api.auth');
    Route::post('cancelPujaBooking', [PujaController::class, 'cancelPujaBooking'])->middleware('api.auth');
    Route::post('getPujaOrderDetails', [PujaController::class, 'getPujaOrderDetails'])->middleware('api.auth');

// Course Related Routes
Route::post('getCourseCategory', [CourseController::class, 'getCourseCategory']);
Route::post('getCourse', [CourseController::class, 'getCourse']);
Route::post('getCourseDetails', [CourseController::class, 'getCourseDetails']);
Route::post('getCourseChapters', [CourseController::class, 'getCourseChapters']);
Route::post('addCourseOrder', [CourseController::class, 'addCourseOrder']);
Route::post('getCourseOrderlist', [CourseController::class, 'getCourseOrderlist']);
Route::post('courseCompletion', [CourseController::class, 'courseCompletion']);

Route::post('checkReferral', [\App\Http\Controllers\API\User\ReferralController::class, 'checkReferral'])->middleware('throttle:30,1');
Route::middleware('api.auth')->group(function () {
    Route::get('myReferral', [\App\Http\Controllers\API\User\ReferralController::class, 'myReferral']);
    Route::get('referralHistory', [\App\Http\Controllers\API\User\ReferralController::class, 'referralHistory']);
    Route::get('referralStats', [\App\Http\Controllers\API\User\ReferralController::class, 'referralStats']);
});


Route::post('/store-defaulter-message', [DefaulterMessageController::class, 'storeDefaulterMessage'])->middleware('api.auth');
Route::post('getDocumentList', [AstrologerController::class, 'getDocumentList'])->middleware('api.auth');

    // Astrologer Puja Api
    Route::post('getAstrologerPujaBookings', [AstrologerPujaController::class, 'getAstrologerPujaBookings'])->middleware('api.auth');
    Route::post('getAstrologerPujaBookingDetails', [AstrologerPujaController::class, 'getAstrologerPujaBookingDetails']);
    Route::post('getAstrologerPujaOrderDetails', [AstrologerPujaController::class, 'getAstrologerPujaBookingDetails']);
    Route::post('getAstrologerPujaDetails', [AstrologerPujaController::class, 'getAstrologerPujaBookingDetails']);
    Route::post('respondPujaBooking', [AstrologerPujaController::class, 'respondPujaBooking'])->middleware('api.auth');
    Route::post('startPujaCeremony', [AstrologerPujaController::class, 'startPujaCeremony'])->middleware('api.auth');
    Route::post('uploadPujaProof', [AstrologerPujaController::class, 'uploadPujaProof'])->middleware('api.auth');
    Route::post('astrologerPujaList', [AstrologerPujaController::class, 'astrologerPujaList']);
    Route::post('addAstrologerPuja', [AstrologerPujaController::class, 'addAstrologerPuja'])->middleware('astrologer:own');
    Route::post('deleteAstrologerPuja', [AstrologerPujaController::class, 'deleteAstrologerPuja'])->middleware('astrologer:own');
    Route::post('sendPujatoUser', [AstrologerPujaController::class, 'sendPujatoUser'])->name('api.sendPujatoUser')->middleware('astrologer:own');

    // Show Suggested Puja to user
    Route::post('suggestedAstrologerPuja', [AstrologerPujaController::class, 'suggestedAstrologerPuja']);
    Route::post('deleteSuggestedPuja', [AstrologerPujaController::class, 'deleteSuggestedPuja'])->middleware('api.auth');

// Training Video APi
Route::post('getTrainingVideo', [TrainingVideoController::class, 'getTrainingVideo']);


Route::post('faq-list',[DashboardController::class, 'faqList'])->name('api.user.faqList');

// Fast2SMS Webhook Route
Route::post('/fast2sms-webhook', [SmsWebhookController::class, 'handleWebhook']);

// AI Reading (Palm & Face Reading) APIs
Route::get('ai-reading/config', [\App\Http\Controllers\API\User\AiReadingController::class, 'getConfig']);
Route::post('ai-reading/config', [\App\Http\Controllers\API\User\AiReadingController::class, 'getConfig']);

Route::group(['middleware' => ['api.auth']], function () {
    Route::post('astro-shop/razorpay/create-order', [UserOrderController::class, 'createRazorpayOrder']);
    Route::post('astro-shop/razorpay/verify-payment', [UserOrderController::class, 'verifyRazorpayPayment']);
    Route::post('ai-reading/create-order', [\App\Http\Controllers\API\User\AiReadingController::class, 'createOrder']);
    Route::get('ai-reading/order-status/{orderId}', [\App\Http\Controllers\API\User\AiReadingController::class, 'getOrderStatus']);
    Route::post('ai-reading/order-status', [\App\Http\Controllers\API\User\AiReadingController::class, 'getOrderStatus']);
    Route::get('ai-reading/user-reports', [\App\Http\Controllers\API\User\AiReadingController::class, 'getUserReports']);
    Route::post('ai-reading/user-reports', [\App\Http\Controllers\API\User\AiReadingController::class, 'getUserReports']);
    Route::get('ai-reading/report-details/{orderId}', [\App\Http\Controllers\API\User\AiReadingController::class, 'getReportDetails']);
    Route::post('ai-reading/report-details', [\App\Http\Controllers\API\User\AiReadingController::class, 'getReportDetails']);
});