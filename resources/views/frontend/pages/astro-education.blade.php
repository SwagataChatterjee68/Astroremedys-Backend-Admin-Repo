@extends('frontend.layout.master')

@section('content')
<style>
    /* Premium Astrology Education & Reports Page Styles */
    .edu-page-container {
        background-color: #FFF8CC;
        min-height: 85vh;
        padding-top: 24px;
        padding-bottom: 60px;
        font-family: 'Inter', sans-serif;
    }

    .edu-header-title {
        font-family: 'Playfair Display', serif;
        font-size: 2.2rem;
        font-weight: 800;
        color: #0f172a;
        text-align: center;
        margin-bottom: 30px;
    }

    .edu-report-card {
        background: #FFFDF0;
        border: 2px solid #F7E580;
        border-radius: 24px;
        padding: 22px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
        height: 100%;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04);
        position: relative;
    }

    .edu-report-card:hover, .edu-report-card.active-cat-card {
        background: linear-gradient(135deg, #FFFDE6 0%, #FFF8CC 100%);
        border-color: #FBC02D;
        transform: translateY(-4px);
        box-shadow: 0 12px 25px rgba(251, 192, 45, 0.35);
    }

    .edu-card-left {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .edu-icon-box {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: #FFF9DB;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #d97706;
        font-size: 22px;
        border: 1.5px solid #FDE047;
        flex-shrink: 0;
    }

    .edu-card-title {
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 4px;
        line-height: 1.2;
    }

    .edu-card-subtitle {
        font-size: 0.85rem;
        color: #64748b;
        margin: 0;
        line-height: 1.3;
    }

    .edu-arrow-btn {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #FBC02D;
        color: #000000;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        transition: transform 0.2s ease, background 0.2s ease;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(251, 192, 45, 0.4);
    }

    .edu-report-card:hover .edu-arrow-btn, .edu-report-card.active-cat-card .edu-arrow-btn {
        transform: translateX(4px);
        background: #FFA000;
    }

    /* Product Grid Styling */
    .edu-product-card {
        background: #FFFDF0;
        border: 2px solid #F7E580;
        border-radius: 20px;
        padding: 16px 14px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
        transition: all 0.25s ease;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04);
        position: relative;
    }

    .edu-product-card:hover {
        border-color: #FBC02D;
        transform: translateY(-4px);
        box-shadow: 0 10px 22px rgba(251, 192, 45, 0.3);
    }

    .book-cover-wrap {
        width: 100%;
        height: 160px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
        position: relative;
    }

    .book-cover-img {
        max-height: 150px;
        max-width: 100%;
        object-fit: contain;
        filter: drop-shadow(0 8px 12px rgba(0, 0, 0, 0.15));
        transition: transform 0.3s ease;
    }

    .edu-product-card:hover .book-cover-img {
        transform: scale(1.04);
    }

    .product-title {
        font-size: 1rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 6px;
        text-align: left;
        line-height: 1.3;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 42px;
    }

    .plan-duration-badge {
        display: inline-block;
        background: #FFF9DB;
        color: #b45309;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 12px;
        margin-bottom: 12px;
        border: 1px solid #FDE047;
        width: fit-content;
    }

    .product-bottom-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: auto;
        padding-top: 8px;
    }

    .product-price {
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
    }

    .btn-buy-now {
        background: #FBC02D;
        color: #000000;
        border: none;
        border-radius: 20px;
        padding: 6px 20px;
        font-weight: 800;
        font-size: 13px;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 4px 10px rgba(251, 192, 45, 0.3);
    }

    .btn-buy-now:hover {
        background: #FFA000;
        transform: scale(1.05);
        color: #000000;
    }

    .btn-view-now {
        border-radius: 20px;
        padding: 6px 16px;
        font-weight: 700;
        font-size: 13px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .empty-state-box {
        background: #FFFDF0;
        border: 2px dashed #F7E580;
        border-radius: 24px;
        padding: 40px 20px;
        text-align: center;
    }

    .modal-input-field {
        border: 1.5px solid #FDE047;
        border-radius: 25px;
        padding: 10px 18px;
        background: #ffffff;
        font-size: 14px;
    }
    .modal-input-field:focus {
        border-color: #FFA000;
        outline: none;
        box-shadow: 0 0 0 3px rgba(255, 160, 0, 0.2);
    }
</style>

<div class="edu-page-container">
    <div class="container" style="max-width: 1240px;">
        
        <!-- Page Main Heading -->
        <h1 class="edu-header-title">Explore Astrology Courses & PDF Reports</h1>

        <!-- 4 Top Category Cards Grid (2 Rows x 2 Columns) -->
        <div class="row mb-5">
            <!-- 1. Astrology Courses -->
            <div class="col-lg-6 col-md-6 mb-3">
                <div class="edu-report-card active-cat-card" id="cat-card-courses" onclick="switchCategory('courses')">
                    <div class="edu-card-left">
                        <div class="edu-icon-box">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                        <div>
                            <div class="edu-card-title">Astrology Courses</div>
                            <p class="edu-card-subtitle">Learn Vedic Astrology, Numerology, Tarot & more from certified experts</p>
                        </div>
                    </div>
                    <div class="edu-arrow-btn">
                        <i class="fa-solid fa-chevron-right"></i>
                    </div>
                </div>
            </div>

            <!-- 2. Kundli PDF Report -->
            <div class="col-lg-6 col-md-6 mb-3">
                <div class="edu-report-card" id="cat-card-kundli" onclick="switchCategory('kundli')">
                    <div class="edu-card-left">
                        <div class="edu-icon-box">
                            <i class="fa-solid fa-file-pdf"></i>
                        </div>
                        <div>
                            <div class="edu-card-title">Kundli PDF Report</div>
                            <p class="edu-card-subtitle">Get your comprehensive Kundli birth chart & horoscope analysis PDF</p>
                        </div>
                    </div>
                    <div class="edu-arrow-btn">
                        <i class="fa-solid fa-chevron-right"></i>
                    </div>
                </div>
            </div>

            <!-- 3. Matchmaking PDF Report -->
            <div class="col-lg-6 col-md-6 mb-3">
                <div class="edu-report-card" id="cat-card-matchmaking" onclick="switchCategory('matchmaking')">
                    <div class="edu-card-left">
                        <div class="edu-icon-box">
                            <i class="fa-solid fa-heart"></i>
                        </div>
                        <div>
                            <div class="edu-card-title">Matchmaking PDF Report</div>
                            <p class="edu-card-subtitle">Check Kundli compatibility, Ashta Koota gun milan & marriage forecast</p>
                        </div>
                    </div>
                    <div class="edu-arrow-btn">
                        <i class="fa-solid fa-chevron-right"></i>
                    </div>
                </div>
            </div>

            <!-- 4. Remedies Report -->
            <div class="col-lg-6 col-md-6 mb-3">
                <div class="edu-report-card" id="cat-card-remedies" onclick="switchCategory('remedies')">
                    <div class="edu-card-left">
                        <div class="edu-icon-box">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                        </div>
                        <div>
                            <div class="edu-card-title">Remedies Report</div>
                            <p class="edu-card-subtitle">Personalized Gemstones, Rudraksha & Lal Kitab solutions</p>
                        </div>
                    </div>
                    <div class="edu-arrow-btn">
                        <i class="fa-solid fa-chevron-right"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dynamic Category Title Section -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h3 class="font-weight-bold text-dark mb-0" id="selectedCatHeader" style="font-size: 1.4rem;">
                <i class="fa-solid fa-graduation-cap text-warning mr-2"></i> Available Astrology Courses
            </h3>
            <span class="badge badge-warning px-3 py-2 text-dark font-weight-bold" id="itemCountBadge" style="background:#FDE047; border-radius: 14px;">
                Loading...
            </span>
        </div>

        <!-- Dynamic Product Items Grid -->
        <div class="row" id="productGrid">
            <!-- Dynamically populated via Javascript -->
        </div>

    </div>
</div>

@php
    $session = new \Symfony\Component\HttpFoundation\Session\Session();
    $token = $session->get('token');
    $userWalletAmount = 0;
    $purchasedPlanIds = [];
    $purchasedCourseIds = [];
    $purchasedReportFiles = [];

    $purchasedProductIds = [];
    if (authcheck()) {
        $userId = authcheck()['id'];
        $purchasedProductIds = \App\Models\ReportPurchase::where('user_id', $userId)->where('payment_status', 'success')
            ->pluck('report_product_id')->map(fn ($id) => (int) $id)->all();
        $userWalletAmount = (float) (DB::table('user_wallets')->where('userId', $userId)->value('amount') ?? 0);
        
        $myReports = DB::table('user_reports')
            ->where('userId', $userId)
            ->where('isDelete', 0)
            ->get();
            
        foreach ($myReports as $rep) {
            if ($rep->reportType) {
                $purchasedPlanIds[] = (string) $rep->reportType;
                if (!empty($rep->reportFile)) {
                    $purchasedReportFiles[(string) $rep->reportType] = $rep->reportFile;
                }
            }
            if (!empty($rep->comments)) {
                $purchasedPlanIds[] = $rep->comments;
            }
        }

        $myCourses = DB::table('course_orders')
            ->where('astrologerId', $userId)
            ->pluck('course_id')
            ->toArray();
        $purchasedCourseIds = array_map('intval', $myCourses);
    }

    $coursesList = \App\Models\Course::where('isActive', 1)->get()->map(function($c) use ($purchasedCourseIds) {
        $isBought = in_array((int)$c->id, $purchasedCourseIds);
        return [
            'id' => 'course_' . $c->id,
            'raw_id' => $c->id,
            'title' => $c->name,
            'plan' => 'Certification Course',
            'price' => '₹ ' . number_format($c->course_price ?? 999, 0) . '/-',
            'numericPrice' => (float)($c->course_price ?? 999),
            'image' => !empty($c->image) ? asset($c->image) : asset('public/frontend/images/kundli-reports/vedic_course_book.svg'),
            'type' => 'courses',
            'isPurchased' => $isBought,
            'viewUrl' => url('/course-details/' . $c->id)
        ];
    });

    // All active report products categorized
    $allProducts = \App\Models\ReportProduct::where('is_active', 1)->get();

    // 1. Kundli Plans & Products
    $dbKundliPlans = \App\Models\ReportPlan::where('isActive', 1)->where('isDelete', 0)->where('report_type', 'kundli')->get()->map(function($p) use ($purchasedPlanIds, $purchasedReportFiles) {
        $isBought = in_array((string)$p->id, $purchasedPlanIds);
        $file = $purchasedReportFiles[(string)$p->id] ?? ($p->pdf_file ?? null);
        return [
            'id' => $p->id,
            'title' => $p->title,
            'plan' => $p->plan,
            'price' => '₹ ' . number_format($p->price, 0) . '/-',
            'numericPrice' => (float)$p->price,
            'image' => !empty($p->image) ? asset($p->image) : asset('public/frontend/images/kundli-reports/kundli_1yr.svg'),
            'type' => 'kundli',
            'isPurchased' => $isBought,
            'pdf_file' => $isBought && $file ? asset($file) : null
        ];
    });

    $prodKundli = $allProducts->filter(function($prod) {
        $t = strtolower($prod->title ?? '');
        return (strpos($t, 'remed') === false && strpos($t, 'vastu') === false && strpos($t, 'switch') === false && strpos($t, 'milan') === false && strpos($t, 'match') === false && strpos($t, 'course') === false);
    })->map(function($prod) use ($purchasedProductIds) {
        $prodKey = 'product_' . $prod->id;
        $isBought = in_array((int) $prod->id, $purchasedProductIds, true);
        // A product can hold many PDFs; a bundle opens from My Reports, where all of them are listed
        $file = count($prod->pdf_file_path) === 1 ? $prod->pdf_file_path[0] : null;
        return [
            'id' => $prodKey,
            'title' => $prod->title,
            'plan' => 'PDF Report',
            'price' => '₹ ' . number_format($prod->price, 0) . '/-',
            'numericPrice' => (float)$prod->price,
            'image' => !empty($prod->image) ? asset($prod->image) : asset('public/frontend/images/kundli-reports/kundli_5yr.svg'),
            'type' => 'kundli',
            'isPurchased' => $isBought,
            'pdf_file' => $isBought && $file ? asset($file) : null
        ];
    });

    $kundliPlans = $dbKundliPlans->concat($prodKundli);

    // 2. Matchmaking Plans & Products
    $dbMatchmakingPlans = \App\Models\ReportPlan::where('isActive', 1)->where('isDelete', 0)->where('report_type', 'matchmaking')->get()->map(function($p) use ($purchasedPlanIds, $purchasedReportFiles) {
        $isBought = in_array((string)$p->id, $purchasedPlanIds);
        $file = $purchasedReportFiles[(string)$p->id] ?? ($p->pdf_file ?? null);
        return [
            'id' => $p->id,
            'title' => $p->title,
            'plan' => $p->plan,
            'price' => '₹ ' . number_format($p->price, 0) . '/-',
            'numericPrice' => (float)$p->price,
            'image' => !empty($p->image) ? asset($p->image) : asset('public/frontend/images/kundli-reports/matchmaking_report_cover.svg'),
            'type' => 'matchmaking',
            'isPurchased' => $isBought,
            'pdf_file' => $isBought && $file ? asset($file) : null
        ];
    });

    $prodMatchmaking = $allProducts->filter(function($prod) {
        $t = strtolower($prod->title ?? '');
        return (strpos($t, 'milan') !== false || strpos($t, 'match') !== false || strpos($t, 'couple') !== false);
    })->map(function($prod) use ($purchasedProductIds) {
        $prodKey = 'product_' . $prod->id;
        $isBought = in_array((int) $prod->id, $purchasedProductIds, true);
        // A product can hold many PDFs; a bundle opens from My Reports, where all of them are listed
        $file = count($prod->pdf_file_path) === 1 ? $prod->pdf_file_path[0] : null;
        return [
            'id' => $prodKey,
            'title' => $prod->title,
            'plan' => 'PDF Report',
            'price' => '₹ ' . number_format($prod->price, 0) . '/-',
            'numericPrice' => (float)$prod->price,
            'image' => !empty($prod->image) ? asset($prod->image) : asset('public/frontend/images/kundli-reports/kundli_milan.svg'),
            'type' => 'matchmaking',
            'isPurchased' => $isBought,
            'pdf_file' => $isBought && $file ? asset($file) : null
        ];
    });

    $matchmakingPlans = $dbMatchmakingPlans->concat($prodMatchmaking);

    // 3. Remedies Plans & Products
    $dbRemediesPlans = \App\Models\ReportPlan::where('isActive', 1)->where('isDelete', 0)->where('report_type', 'remedies')->get()->map(function($p) use ($purchasedPlanIds, $purchasedReportFiles) {
        $isBought = in_array((string)$p->id, $purchasedPlanIds);
        $file = $purchasedReportFiles[(string)$p->id] ?? ($p->pdf_file ?? null);
        return [
            'id' => $p->id,
            'title' => $p->title,
            'plan' => $p->plan,
            'price' => '₹ ' . number_format($p->price, 0) . '/-',
            'numericPrice' => (float)$p->price,
            'image' => !empty($p->image) ? asset($p->image) : asset('public/frontend/images/kundli-reports/vedic_remedies_guidance.svg'),
            'type' => 'remedies',
            'isPurchased' => $isBought,
            'pdf_file' => $isBought && $file ? asset($file) : null
        ];
    });

    $prodRemedies = $allProducts->filter(function($prod) {
        $t = strtolower($prod->title ?? '');
        return (strpos($t, 'remed') !== false || strpos($t, 'vastu') !== false || strpos($t, 'switch') !== false);
    })->map(function($prod) use ($purchasedProductIds) {
        $prodKey = 'product_' . $prod->id;
        $isBought = in_array((int) $prod->id, $purchasedProductIds, true);
        // A product can hold many PDFs; a bundle opens from My Reports, where all of them are listed
        $file = count($prod->pdf_file_path) === 1 ? $prod->pdf_file_path[0] : null;
        return [
            'id' => $prodKey,
            'title' => $prod->title,
            'plan' => 'PDF Report',
            'price' => '₹ ' . number_format($prod->price, 0) . '/-',
            'numericPrice' => (float)$prod->price,
            'image' => !empty($prod->image) ? asset($prod->image) : asset('public/frontend/images/kundli-reports/remedies_book.svg'),
            'type' => 'remedies',
            'isPurchased' => $isBought,
            'pdf_file' => $isBought && $file ? asset($file) : null
        ];
    });

    $remediesPlans = $dbRemediesPlans->concat($prodRemedies);
@endphp

<!-- 1. CUSTOMER & BIRTH DETAILS FORM MODAL (For Kundli & Matchmaking Reports - Matching Image 3) -->
<div class="modal fade" id="productBuyModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius: 24px; background-color: #FFFDF0; border: 2px solid #F7E580; overflow: hidden; box-shadow: 0 15px 35px rgba(0,0,0,0.18);">
            
            <div class="modal-header align-items-center py-2 px-3" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000;">
                <div class="d-flex align-items-center">
                    <img id="formModalBookImg" src="" style="width: 46px; height: 46px; object-fit: contain; border-radius: 8px; margin-right: 12px; background: #fff; padding: 2px; box-shadow: 0 2px 6px rgba(0,0,0,0.1);">
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0 text-dark" id="formModalTitle" style="font-size: 16px;">Report Title</h5>
                        <small class="text-dark font-weight-bold font-12"><i class="fa-solid fa-tag mr-1"></i> Price: <span id="formModalPriceText">₹ 0.00</span></small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 font-weight-bold" data-dismiss="modal">Close</button>
            </div>

            <div class="modal-body p-4">
                <form id="orderReportDetailsForm" method="POST">
                    @csrf
                    <input type="hidden" name="plan_id" id="formModalPlanId" value="">
                    
                    <div class="row">
                        <!-- Full Name -->
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold font-13 text-dark mb-1">Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control modal-input-field strict-text-only" name="firstName" id="formFullName" value="{{ authcheck()['name'] ?? '' }}" placeholder="Enter Full Name" required>
                        </div>

                        <!-- Date of Birth -->
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold font-13 text-dark mb-1">DOB (Date of Birth) <span class="text-danger">*</span></label>
                            <input type="date" class="form-control modal-input-field" name="birthDate" id="formBirthDate" value="{{ date('Y-m-d') }}" required>
                        </div>

                        <!-- Birth Time -->
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold font-13 text-dark mb-1">Time (Birth Time) <span class="text-danger">*</span></label>
                            <input type="time" class="form-control modal-input-field" name="birthTime" id="formBirthTime" value="12:00" required>
                        </div>

                        <!-- Birth Place -->
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold font-13 text-dark mb-1">Place (Birth Place) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control modal-input-field strict-text-only" name="birthPlace" id="formBirthPlace" placeholder="Birth City, State, Country" value="India" required>
                        </div>

                        <!-- Calling Number -->
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold font-13 text-dark mb-1">Calling NO. <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control modal-input-field strict-digits-only" name="contactNo" id="formCallingNo" maxlength="10" pattern="^[0-9]{10}$" value="{{ authcheck()['contactNo'] ?? '' }}" placeholder="10-digit Mobile Number" required>
                        </div>

                        <!-- WhatsApp Number -->
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold font-13 text-dark mb-1">WP. NO (WhatsApp No.)</label>
                            <input type="tel" class="form-control modal-input-field strict-digits-only" name="whatsapp_no" id="formWhatsAppNo" maxlength="10" pattern="^[0-9]{10}$" value="{{ authcheck()['contactNo'] ?? '' }}" placeholder="10-digit WhatsApp Number">
                        </div>

                        <!-- Email -->
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold font-13 text-dark mb-1">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control modal-input-field" name="email" id="formEmail" value="{{ authcheck()['email'] ?? '' }}" placeholder="email@example.com" required>
                        </div>

                        <!-- PIN Code -->
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold font-13 text-dark mb-1">PIN (Pincode) <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control modal-input-field strict-digits-only" name="pincode" id="formPincode" maxlength="6" pattern="^[0-9]{6}$" placeholder="6-digit Pincode (e.g. 700001)" required>
                        </div>

                        <!-- City -->
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold font-13 text-dark mb-1">City <span class="text-danger">*</span></label>
                            <input type="text" class="form-control modal-input-field strict-text-only" name="city" id="formCity" placeholder="City (Letters only)" required>
                        </div>

                        <!-- State -->
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold font-13 text-dark mb-1">State <span class="text-danger">*</span></label>
                            <input type="text" class="form-control modal-input-field strict-text-only" name="state" id="formState" placeholder="State (Letters only)" required>
                        </div>

                        <!-- Country -->
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold font-13 text-dark mb-1">Country <span class="text-danger">*</span></label>
                            <input type="text" class="form-control modal-input-field strict-text-only" name="country" id="formCountry" value="India" required>
                        </div>

                        <!-- Submit Button -->
                        <div class="col-12 pt-2">
                            <button type="submit" class="btn btn-block font-weight-bold font-16 py-2" id="btnSubmitReportOrder" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000; border: none; border-radius: 25px; height: 48px; box-shadow: 0 4px 15px rgba(251,192,45,0.4);">
                                <i class="fa-solid fa-lock mr-1"></i> PAY & ORDER NOW (<span id="formModalBtnPrice">₹ 0.00</span>)
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- 2. DIRECT BUY / PAYMENT GATEWAY CONFIRMATION MODAL (For Remedies & Astrology Courses) -->
<div class="modal fade" id="directBuyModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" style="border-radius: 24px; background-color: #FFFDF0; border: 2px solid #F7E580; overflow: hidden; box-shadow: 0 15px 35px rgba(0,0,0,0.18);">
            <div class="modal-header align-items-center" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000; padding: 14px 20px;">
                <h5 class="modal-title font-weight-bold mb-0" style="color:#000; font-size: 1.1rem;">
                    <i class="fa-solid fa-lock mr-2"></i> Confirm Purchase & Pay
                </h5>
                <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 font-weight-bold" data-dismiss="modal">Close</button>
            </div>
            
            <div class="modal-body p-4 text-center">
                <div class="mb-3">
                    <img id="directBuyImg" src="" style="width: 80px; height: 80px; object-fit: contain; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                </div>
                <h5 class="font-weight-bold text-dark mb-1" id="directBuyTitle">Report Title</h5>
                <p class="text-muted font-13 mb-3" id="directBuyDuration">Standard PDF Report Plan</p>

                <div class="p-3 mb-4 rounded-xl d-flex justify-content-between align-items-center" style="background: #fff8cc; border: 1.5px solid #f7e580; border-radius: 16px;">
                    <div class="text-left">
                        <small class="text-muted d-block font-12">Total Amount</small>
                        <span class="font-weight-bold text-dark font-22" id="directBuyPriceLabel">₹ 0/-</span>
                    </div>
                    <div class="text-right">
                        <small class="text-muted d-block font-12">Secure Gateway</small>
                        <span class="font-weight-bold font-14 text-success"><i class="fa-solid fa-shield-halved mr-1"></i> UPI / Card / NetBanking</span>
                    </div>
                </div>

                <button type="button" class="btn btn-block btn-warning rounded-pill py-2 font-weight-bold font-16" id="btnConfirmDirectPay" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); border:none; color:#000; height: 48px; box-shadow: 0 4px 15px rgba(251,192,45,0.4);">
                    <i class="fa-solid fa-bolt mr-1"></i> PAY NOW & UNLOCK
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
    const categoryData = {
        courses: {
            title: 'Available Astrology Courses',
            icon: 'fa-graduation-cap',
            type: 'courses',
            items: @json($coursesList)
        },
        kundli: {
            title: 'Kundli PDF Report Plans',
            icon: 'fa-file-pdf',
            type: 'kundli',
            items: @json($kundliPlans)
        },
        matchmaking: {
            title: 'Matchmaking PDF Report Plans',
            icon: 'fa-heart',
            type: 'matchmaking',
            items: @json($matchmakingPlans)
        },
        remedies: {
            title: 'Remedies PDF Guidance Reports',
            icon: 'fa-wand-magic-sparkles',
            type: 'remedies',
            items: @json($remediesPlans)
        }
    };

    let currentCategoryKey = 'courses';
    let selectedPlanData = null;

    function addslashes(str) {
        if (!str) return '';
        return (str + '').replace(/[\\"'\0]/g, "\\$&");
    }

    function switchCategory(catKey) {
        currentCategoryKey = catKey;
        
        // Update active class on 4 top cards
        document.querySelectorAll('.edu-report-card').forEach(c => c.classList.remove('active-cat-card'));
        const activeCard = document.getElementById('cat-card-' + catKey);
        if (activeCard) activeCard.classList.add('active-cat-card');

        const catObj = categoryData[catKey] || categoryData.courses;
        
        // Update category headline
        const headerElem = document.getElementById('selectedCatHeader');
        if (headerElem) {
            headerElem.innerHTML = `<i class="fa-solid ${catObj.icon} text-warning mr-2"></i> ${catObj.title}`;
        }
        
        const badgeElem = document.getElementById('itemCountBadge');
        if (badgeElem) {
            badgeElem.innerText = (catObj.items ? catObj.items.length : 0) + ' Items';
        }
        
        // Render items grid
        const grid = document.getElementById('productGrid');
        if (!grid) return;

        if (catObj.items && catObj.items.length > 0) {
            grid.innerHTML = '';
            catObj.items.forEach(item => {
                const coverImg = item.image ? item.image : '{{ asset("public/frontend/images/kundli-reports/kundli_1yr.svg") }}';
                const itemPrice = item.price || '₹ 0/-';
                const durationLabel = item.plan ? `<div class="plan-duration-badge"><i class="fa-solid fa-clock mr-1"></i> ${item.plan}</div>` : '';
                
                let actionBtn = '';
                if (item.isPurchased) {
                    if (item.pdf_file) {
                        actionBtn = `<a href="${item.pdf_file}" target="_blank" class="btn-view-now" style="background: linear-gradient(90deg, #10b981 0%, #059669 100%); color: #fff; border: none; border-radius: 20px; padding: 6px 16px; font-weight: 700; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; box-shadow: 0 4px 12px rgba(16,185,129,0.3);"><i class="fa-solid fa-file-pdf mr-1"></i> View PDF</a>`;
                    } else if (item.type === 'courses') {
                        actionBtn = `<a href="${item.viewUrl || '/user-course-list'}" class="btn-view-now" style="background: linear-gradient(90deg, #3b82f6 0%, #2563eb 100%); color: #fff; border: none; border-radius: 20px; padding: 6px 16px; font-weight: 700; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; box-shadow: 0 4px 12px rgba(37,99,235,0.3);"><i class="fa-solid fa-circle-play mr-1"></i> View Course</a>`;
                    } else {
                        actionBtn = `<a href="{{ route('front.getMyReport') }}" class="btn-view-now" style="background: linear-gradient(90deg, #0284c7 0%, #0369a1 100%); color: #fff; border: none; border-radius: 20px; padding: 6px 16px; font-weight: 700; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; box-shadow: 0 4px 12px rgba(2,132,199,0.3);"><i class="fa-solid fa-eye mr-1"></i> View Report</a>`;
                    }
                } else {
                    actionBtn = `<button class="btn-buy-now" id="btn-buy-${item.id}" onclick="handleItemBuyClick('${item.id}', '${addslashes(item.title)}', '${addslashes(item.plan || '')}', '${item.numericPrice || 0}', '${item.type || 'kundli'}', '${item.image || ''}')">Buy</button>`;
                }

                grid.innerHTML += `
                    <div class="col-lg-3 col-md-6 col-sm-6 mb-4">
                        <div class="edu-product-card" id="card-box-${item.id}" style="position: relative;">
                            <div class="book-cover-wrap">
                                <img src="${coverImg}" class="book-cover-img" alt="${item.title}" onerror="this.src='{{ asset("public/frontend/images/kundli-reports/kundli_1yr.svg") }}';">
                                <span class="badge badge-success position-absolute purchased-badge-${item.id}" style="top: 10px; right: 10px; border-radius: 12px; font-weight: 800; font-size: 11px; padding: 4px 8px; background: #10b981; color: #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.2); display: ${item.isPurchased ? 'inline-block' : 'none'};"><i class="fa-solid fa-check mr-1"></i> Purchased</span>
                            </div>
                            <div class="product-title" title="${item.title}">${item.title}</div>
                            ${durationLabel}
                            <div class="product-bottom-row">
                                <span class="product-price">${itemPrice}</span>
                                <div class="action-btn-container" id="action-wrap-${item.id}">
                                    ${actionBtn}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
        } else {
            grid.innerHTML = `
                <div class="col-12 mb-4">
                    <div class="empty-state-box">
                        <i class="fa-solid ${catObj.icon} text-warning mb-3" style="font-size: 3rem; opacity: 0.6;"></i>
                        <h4 class="font-weight-bold text-dark mb-2">No Plans Added Yet</h4>
                        <p class="text-muted mb-0">No active records for ${catObj.title}. When plans are created in the Admin Panel, they will appear here automatically.</p>
                    </div>
                </div>
            `;
        }
    }

    // MAIN ROUTER FOR BUY CLICKS:
    // - Kundli & Matchmaking -> Opens Birth Details Form Modal (#productBuyModal)
    // - Remedies & Courses -> Opens Direct Payment Gateway Modal (#directBuyModal)
    function handleItemBuyClick(planId, title, planDuration, price, reportType, image) {
        @if(!authcheck())
            $('#loginSignUp').modal('show');
            return;
        @endif

        selectedPlanData = {
            plan_id: planId,
            title: title,
            duration: planDuration,
            price: price,
            type: reportType,
            image: image
        };

        if (reportType === 'kundli' || reportType === 'matchmaking') {
            // OPEN INTAKE FORM (Image 3)
            $('#formModalPlanId').val(planId);
            $('#formModalTitle').text(title);
            $('#formModalPriceText').text('₹ ' + parseFloat(price).toFixed(2));
            $('#formModalBtnPrice').text('₹ ' + parseFloat(price).toFixed(2));
            $('#formModalBookImg').attr('src', image || '{{ asset("public/frontend/images/kundli-reports/kundli_1yr.svg") }}');
            


            $('#productBuyModal').modal('show');
        } else {
            // OPEN DIRECT PAY NOW POPUP FOR REMEDIES & COURSES
            $('#directBuyImg').attr('src', image || '{{ asset("public/frontend/images/kundli-reports/remedies_book.svg") }}');
            $('#directBuyTitle').text(title);
            $('#directBuyDuration').text(planDuration || 'Standard Guidance Plan');
            $('#directBuyPriceLabel').text('₹ ' + price + '/-');

            $('#directBuyModal').modal('show');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const urlCat = urlParams.get('category');
        if (urlCat && categoryData[urlCat]) {
            currentCategoryKey = urlCat;
        }

        // Render initial active category
        switchCategory(currentCategoryKey);

        // 1. SUBMIT INTAKE FORM (Kundli & Matchmaking)
        $('#orderReportDetailsForm').on('submit', function(e) {
            e.preventDefault();
            
            const btn = $('#btnSubmitReportOrder');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-2"></span> Submitting & Processing...');

            $.ajax({
                url: "{{ route('front.orderReportPlan') }}",
                type: "POST",
                data: $(this).serialize(),
                success: function(res) {
                    btn.prop('disabled', false).html('<i class="fa-solid fa-lock mr-1"></i> PAY & ORDER NOW (' + $('#formModalBtnPrice').text() + ')');
                    
                    if (res && res.status === 200) {
                        $('#productBuyModal').modal('hide');
                        toastr.success(res.message || 'Report ordered successfully!');
                        
                        const itemPlanId = selectedPlanData ? selectedPlanData.plan_id : $('#formModalPlanId').val();
                        
                        // Update in local data
                        Object.keys(categoryData).forEach(k => {
                            categoryData[k].items.forEach(it => {
                                if (it.id == itemPlanId) {
                                    it.isPurchased = true;
                                    if (res.pdf_file) it.pdf_file = res.pdf_file;
                                }
                            });
                        });

                        // Switch button on screen
                        const actionWrap = $('#action-wrap-' + itemPlanId);
                        if (res.pdf_file) {
                            actionWrap.html(`<a href="${res.pdf_file}" target="_blank" class="btn-view-now" style="background: linear-gradient(90deg, #10b981 0%, #059669 100%); color: #fff; border: none; border-radius: 20px; padding: 6px 16px; font-weight: 700; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; box-shadow: 0 4px 12px rgba(16,185,129,0.3);"><i class="fa-solid fa-file-pdf mr-1"></i> View PDF</a>`);
                        } else {
                            actionWrap.html(`<a href="{{ route('front.getMyReport') }}" class="btn-view-now" style="background: linear-gradient(90deg, #0284c7 0%, #0369a1 100%); color: #fff; border: none; border-radius: 20px; padding: 6px 16px; font-weight: 700; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; box-shadow: 0 4px 12px rgba(2,132,199,0.3);"><i class="fa-solid fa-eye mr-1"></i> View Report</a>`);
                        }
                        $('.purchased-badge-' + itemPlanId).show();

                        setTimeout(function() {
                            window.location.href = "{{ route('front.getMyReport') }}";
                        }, 1200);

                    } else if (res && res.insufficient_wallet) {
                        $('#productBuyModal').modal('hide');
                        toastr.warning(res.message || 'Insufficient wallet balance. Redirecting to payment gateway...');
                        setTimeout(function() {
                            window.location.href = "{{ route('front.walletRecharge') }}";
                        }, 1500);
                    } else {
                        toastr.error(res.message || 'Error placing order.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="fa-solid fa-lock mr-1"></i> PAY & ORDER NOW (' + $('#formModalBtnPrice').text() + ')');
                    const err = xhr.responseJSON ? xhr.responseJSON.message : 'Server error occurred.';
                    if (xhr.status === 400 && xhr.responseJSON && xhr.responseJSON.insufficient_wallet) {
                        $('#productBuyModal').modal('hide');
                        toastr.warning(err);
                        setTimeout(function() {
                            window.location.href = "{{ route('front.walletRecharge') }}";
                        }, 1500);
                    } else {
                        toastr.error(err);
                    }
                }
            });
        });

        // 2. DIRECT PAYMENT GATEWAY (Remedies & Courses)
        $('#btnConfirmDirectPay').click(function() {
            if (!selectedPlanData) return;

            const btn = $(this);
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-2"></span> Opening Payment Gateway...');

            $.ajax({
                url: "{{ route('user.addpayment', ['token' => $token]) }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    amount: selectedPlanData.price,
                    payment_for: (selectedPlanData.type === 'courses') ? 'course' : 'report_plan',
                    payment_order_info: {
                        plan_id: selectedPlanData.plan_id,
                        course_id: selectedPlanData.raw_id || 0,
                        type: selectedPlanData.type,
                        title: selectedPlanData.title
                    }
                },
                success: function(res) {
                    if (res && (res.status === 200 || res.url)) {
                        $('#directBuyModal').modal('hide');
                        toastr.info('Opening payment gateway...');
                        window.location.href = res.url;
                    } else {
                        btn.prop('disabled', false).html('<i class="fa-solid fa-bolt mr-1"></i> PAY NOW & UNLOCK');
                        toastr.error(res.message || 'Unable to initiate payment gateway.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="fa-solid fa-bolt mr-1"></i> PAY NOW & UNLOCK');
                    const err = xhr.responseJSON ? (xhr.responseJSON.message || xhr.responseJSON.error) : 'Server error occurred.';
                    toastr.error(err);
                }
            });
        });
    });
</script>
@endsection
