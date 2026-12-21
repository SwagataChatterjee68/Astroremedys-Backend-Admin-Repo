@extends('frontend.layout.master')
@section('content')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

    .report-mobile-wrapper {
        background-color: #f8fafc !important;
        min-height: 90vh;
        padding-bottom: 70px;
        font-family: 'Inter', sans-serif;
    }

    /* Red Top Header Bar matching Screenshot */
    .report-top-header {
        background: linear-gradient(90deg, #d90429 0%, #b7041f 100%) !important;
        color: #ffffff !important;
        padding: 14px 20px;
        box-shadow: 0 4px 14px rgba(217, 4, 41, 0.25);
    }

    .report-top-header .header-title {
        font-weight: 700 !important;
        font-size: 1.25rem;
        margin: 0;
        color: #ffffff !important;
        text-align: center;
        letter-spacing: 0.2px;
    }

    .report-top-header .back-btn {
        color: #ffffff !important;
        font-size: 1.15rem;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
    }

    /* Search Bar Input matching Screenshot */
    .search-products-box {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 30px;
        padding: 10px 20px;
        display: flex;
        align-items: center;
        margin-top: 20px;
        margin-bottom: 24px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
        transition: all 0.2s ease;
    }

    .search-products-box:focus-within {
        border-color: #d90429;
        box-shadow: 0 4px 14px rgba(217, 4, 41, 0.15);
    }

    .search-products-box i {
        color: #d90429;
        font-size: 1.1rem;
        margin-right: 12px;
    }

    .search-products-box input {
        border: none;
        outline: none;
        box-shadow: none;
        background: transparent;
        font-size: 0.95rem;
        color: #0f172a;
        width: 100%;
        font-weight: 500;
    }

    /* Product Cards Grid matching Screenshot */
    .report-grid-card {
        background: #ffffff !important;
        border: 1.5px solid #e2e8f0 !important;
        border-radius: 24px !important;
        padding: 24px 18px 18px 18px !important;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04) !important;
        transition: all 0.25s ease !important;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
    }

    .report-grid-card:hover {
        transform: translateY(-4px) !important;
        box-shadow: 0 12px 28px rgba(217, 4, 41, 0.18) !important;
        border-color: #d90429 !important;
    }

    .book-cover-wrap {
        height: 185px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 14px;
    }

    .book-cover-img {
        max-height: 175px;
        max-width: 100%;
        width: auto;
        object-fit: contain;
        filter: drop-shadow(0 10px 18px rgba(0, 0, 0, 0.16));
        transition: transform 0.25s ease;
    }

    .report-grid-card:hover .book-cover-img {
        transform: scale(1.05);
    }

    .product-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 14px;
        line-height: 1.35;
        min-height: 48px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .product-bottom-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        padding-top: 8px;
        border-top: 1px dashed #f1f5f9;
    }

    .product-price {
        font-size: 1.15rem;
        font-weight: 800;
        color: #d90429;
    }

    .btn-buy-red {
        background: linear-gradient(90deg, #d90429 0%, #b7041f 100%) !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 0.9rem !important;
        padding: 7px 22px !important;
        border-radius: 25px !important;
        border: none !important;
        box-shadow: 0 4px 12px rgba(217, 4, 41, 0.3) !important;
        transition: all 0.2s ease !important;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .btn-buy-red:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(217, 4, 41, 0.45) !important;
        color: #ffffff !important;
    }

    .btn-view-pdf {
        background: #ffffff !important;
        border: 1.5px solid #d90429 !important;
        color: #d90429 !important;
        font-weight: 700 !important;
        font-size: 0.85rem !important;
        padding: 6px 18px !important;
        border-radius: 25px !important;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.2s ease;
    }

    .btn-view-pdf:hover {
        background: #fff0f2 !important;
        transform: translateY(-2px);
    }
</style>

@php
    $cat = $selectedCategory ?? request('category', request('type', 'kundli'));
    $cat = strtolower($cat);
    if (!in_array($cat, ['kundli', 'matchmaking', 'remedies'])) {
        $cat = 'kundli';
    }

    $titles = [
        'kundli' => 'Kundli Report',
        'matchmaking' => 'Matchmaking Report',
        'remedies' => 'Remedies Report'
    ];

    $currentTitle = $titles[$cat] ?? 'Kundli Report';

    // Dummy product datasets for each category
    $dummyProducts = [
        'kundli' => [
            [
                'id' => 'k1',
                'title' => '1 Year Kundli',
                'price' => '₹ 1450/-',
                'raw_price' => 1450,
                'image' => asset('public/frontend/images/kundli-reports/kundli_1yr.svg')
            ],
            [
                'id' => 'k2',
                'title' => '5-year Kundli Report',
                'price' => '₹ 5100/-',
                'raw_price' => 5100,
                'image' => asset('public/frontend/images/kundli-reports/kundli_5yr.svg')
            ],
            [
                'id' => 'k3',
                'title' => 'Lifetime Personalized Kundli (Nakshatra-Based)',
                'price' => '₹ 9999/-',
                'raw_price' => 9999,
                'image' => asset('public/frontend/images/kundli-reports/kundli_lifetime.svg')
            ],
            [
                'id' => 'k4',
                'title' => 'Kundli Milan & Chart Detailed Report',
                'price' => '₹ 2100/-',
                'raw_price' => 2100,
                'image' => asset('public/frontend/images/kundli-reports/kundli_milan.svg')
            ]
        ],
        'matchmaking' => [
            [
                'id' => 'm1',
                'title' => 'Kundli Milan Report',
                'price' => '₹ 399/-',
                'raw_price' => 399,
                'image' => asset('public/frontend/images/kundli-reports/kundli_milan.svg')
            ],
            [
                'id' => 'm2',
                'title' => 'Ashtakoot Guna Milan Report',
                'price' => '₹ 799/-',
                'raw_price' => 799,
                'image' => asset('public/frontend/images/kundli-reports/kundli_milan.svg')
            ],
            [
                'id' => 'm3',
                'title' => 'Marriage Compatibility & Love Report',
                'price' => '₹ 1500/-',
                'raw_price' => 1500,
                'image' => asset('public/frontend/images/kundli-reports/kundli_1yr.svg')
            ],
            [
                'id' => 'm4',
                'title' => 'Couple Matchmaking Complete Analysis',
                'price' => '₹ 2500/-',
                'raw_price' => 2500,
                'image' => asset('public/frontend/images/kundli-reports/kundli_lifetime.svg')
            ]
        ],
        'remedies' => [
            [
                'id' => 'r1',
                'title' => 'Gemstone Recommendation Report',
                'price' => '₹ 500/-',
                'raw_price' => 500,
                'image' => asset('public/frontend/images/kundli-reports/remedies_book.svg')
            ],
            [
                'id' => 'r2',
                'title' => 'Lal Kitab Remedies Report',
                'price' => '₹ 1100/-',
                'raw_price' => 1100,
                'image' => asset('public/frontend/images/kundli-reports/remedies_book.svg')
            ],
            [
                'id' => 'r3',
                'title' => 'Rudraksha & Puja Suggestion Report',
                'price' => '₹ 1800/-',
                'raw_price' => 1800,
                'image' => asset('public/frontend/images/kundli-reports/remedies_book.svg')
            ],
            [
                'id' => 'r4',
                'title' => 'Comprehensive Vedic Remedies Report',
                'price' => '₹ 3100/-',
                'raw_price' => 3100,
                'image' => asset('public/frontend/images/kundli-reports/vedic_course_book.svg')
            ]
        ]
    ];

    $products = $dummyProducts[$cat] ?? $dummyProducts['kundli'];
@endphp

<div class="report-mobile-wrapper">
    <!-- Red Top Header Bar matching Screenshot -->
    <div class="report-top-header mb-3">
        <div class="container d-flex align-items-center">
            <a href="javascript:history.back()" class="back-btn mr-3" title="Back">
                <i class="fa fa-arrow-left"></i>
            </a>
            <h1 class="header-title flex-grow-1 text-center pr-4">{{ $currentTitle }}</h1>
        </div>
    </div>

    <div class="container" style="max-width: 1140px;">
        <!-- Search Products Bar matching Screenshot -->
        <div class="search-products-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="searchProductsInput" placeholder="Search Products" onkeyup="filterProducts()">
        </div>

        <!-- 2 Column Product Cards Grid matching Screenshot -->
        <div class="row" id="productsGrid">
            @foreach($products as $prod)
                <div class="col-6 col-md-4 col-lg-3 mb-4 product-card-col" data-title="{{ strtolower($prod['title']) }}">
                    <div class="report-grid-card">
                        <div class="book-cover-wrap">
                            <img src="{{ $prod['image'] }}" class="book-cover-img" alt="{{ $prod['title'] }}">
                        </div>
                        <div class="product-title">{{ $prod['title'] }}</div>
                        <div class="product-bottom-row">
                            <span class="product-price">{{ $prod['price'] }}</span>
                            <div id="btnArea-{{ $prod['id'] }}">
                                <button class="btn btn-buy-red" onclick="openReportPaymentModal('{{ $prod['id'] }}', '{{ addslashes($prod['title']) }}', {{ $prod['raw_price'] }})">
                                    Buy
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Empty state when search has no match -->
        <div id="noProductsFound" class="text-center py-5 d-none">
            <i class="fa-solid fa-magnifying-glass text-muted mb-3 font-36"></i>
            <p class="text-muted font-16 mb-0">No matching products found.</p>
        </div>
    </div>
</div>

{{-- Payment / Intake Modal --}}
<div class="modal fade" id="reportPaymentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" style="border-radius: 24px; background-color: #FFFDF0; border: 2px solid #F7E580; overflow: hidden;">
            <div class="modal-header align-items-center" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000; padding: 14px 20px;">
                <h5 class="modal-title font-weight-bold" style="color:#000; font-size: 1.1rem;"><i class="fa-solid fa-credit-card mr-2"></i> Purchase Product</h5>
                <button type="button" class="close text-dark opacity-100" data-dismiss="modal" aria-label="Close" style="background: #e69100; border-radius: 50%; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; opacity: 1;">
                    <span aria-hidden="true" style="font-size: 1.2rem; color:#000;">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <form id="reportPaymentForm">
                    @csrf
                    <input type="hidden" id="payProdId" name="product_id" value="">
                    <input type="hidden" id="payReportTitle" name="title" value="">
                    <input type="hidden" id="payAmount" name="amount" value="">

                    <div class="alert mb-3 py-2 px-3 font-14 rounded-pill text-center" style="background:#fff0f3; border:1.5px solid #ffccd5; color:#d90429;">
                        <strong>Product:</strong> <span id="modalProdTitle">Product Title</span> — <strong>₹ <span id="modalAmountLabel">0</span>/-</strong>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-13 text-dark mb-1">Full Name</label>
                        <input type="text" class="form-control rounded-pill px-3" name="name" style="border: 1.5px solid #F7E580; background:#ffffff; height: 46px; font-weight:600;" placeholder="Enter Full Name" required value="{{ authcheck() ? (authcheck()['name'] ?? '') : '' }}">
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-13 text-dark mb-1">Birth Date</label>
                        <input type="date" class="form-control rounded-pill px-3" name="birthDate" style="border: 1.5px solid #F7E580; background:#ffffff; height: 46px; font-weight:600;" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-13 text-dark mb-1">Birth Time</label>
                        <input type="time" class="form-control rounded-pill px-3" name="birthTime" style="border: 1.5px solid #F7E580; background:#ffffff; height: 46px; font-weight:600;" required>
                    </div>

                    <div class="form-group mb-4">
                        <label class="font-weight-bold font-13 text-dark mb-1">Birth Place</label>
                        <input type="text" class="form-control rounded-pill px-3" name="birthPlace" style="border: 1.5px solid #F7E580; background:#ffffff; height: 46px; font-weight:600;" placeholder="City, Country" required>
                    </div>

                    <button type="submit" class="btn font-weight-bold w-100 py-3 rounded-pill shadow-sm" id="paySubmitBtn" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000; border:none; font-size: 1.05rem;">
                        <i class="fa-solid fa-lock mr-1"></i> Proceed & Pay ₹<span id="btnPayAmount">0</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- PDF Preview Modal --}}
<div class="modal fade" id="pdfPreviewModal" tabindex="-1" role="dialog" aria-labelledby="pdfModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 850px;">
        <div class="modal-content" style="border-radius: 24px; border: 1.5px solid #ffccd5;">
            <div class="modal-header align-items-center" style="background: linear-gradient(90deg, #d90429 0%, #b7041f 100%); color: #ffffff; border-radius: 22px 22px 0 0;">
                <h5 class="modal-title font-weight-bold" id="pdfModalTitle" style="color:#fff;"><i class="fa-solid fa-file-pdf mr-2"></i> PDF Report Viewer</h5>
                <button type="button" class="close text-white opacity-100" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true" style="font-size: 1.5rem; color:#fff;">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0" style="background:#f8fafc; min-height: 440px;">
                <div class="p-4 text-center">
                    <div class="py-5">
                        <i class="fa-solid fa-file-pdf text-danger mb-3" style="font-size: 4rem;"></i>
                        <h4 class="font-weight-bold text-dark mb-2" id="pdfModalReportName">Kundli Birth Chart PDF Report</h4>
                        <p class="text-muted font-14 max-w-500 mx-auto">This PDF document contains complete astrological calculations, planetary positions, and expert recommendations.</p>
                        <div class="mt-4">
                            <a id="modalDownloadBtn" href="{{ route('front.getMyReport') }}" class="btn btn-danger font-weight-bold rounded-pill px-4 py-2 font-15" style="background: linear-gradient(90deg, #d90429 0%, #b7041f 100%); border:none;">
                                <i class="fa-solid fa-folder-open mr-1"></i> View in My Reports
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let activeProdId = '';

    function openReportPaymentModal(prodId, title, price) {
        @if(!authcheck())
            $('#loginSignUp').modal('show');
            return;
        @endif

        activeProdId = prodId;
        $('#payProdId').val(prodId);
        $('#payReportTitle').val(title);
        $('#payAmount').val(price);

        $('#modalProdTitle').text(title);
        $('#modalAmountLabel').text(price);
        $('#btnPayAmount').text(price);

        $('#reportPaymentModal').modal('show');
    }

    function convertBuyToViewPdf(prodId, title) {
        const btnArea = document.getElementById('btnArea-' + prodId);
        if (btnArea) {
            btnArea.innerHTML = `
                <button class="btn btn-view-pdf" onclick="openPdfPreview('${addslashes(title)}')">
                    <i class="fa-solid fa-eye"></i> View PDF
                </button>
            `;
        }
    }

    function savePurchasedReportToHistory(prodId, title, price) {
        const now = new Date();
        const dateStr = now.toLocaleDateString('en-GB') + ' ' + now.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        const newRecord = {
            id: prodId,
            title: title,
            price: price,
            date: dateStr
        };

        let history = JSON.parse(localStorage.getItem('user_purchased_reports') || '[]');
        history = history.filter(item => item.id !== prodId);
        history.unshift(newRecord);
        localStorage.setItem('user_purchased_reports', JSON.stringify(history));
    }

    function checkPurchasedProducts() {
        // Check URL parameters for successful payment callback
        const urlParams = new URLSearchParams(window.location.search);
        const paymentStatus = urlParams.get('payment') || urlParams.get('status') || urlParams.get('paymentStatus');
        const successProdId = urlParams.get('prod_id') || urlParams.get('product_id');

        if (paymentStatus === 'success' && successProdId) {
            const pending = JSON.parse(sessionStorage.getItem('pending_report_' + successProdId) || '{}');
            const title = pending.title || 'Astrology Report';
            const price = pending.price || '0';

            localStorage.setItem('purchased_prod_' + successProdId, 'true');
            savePurchasedReportToHistory(successProdId, title, price);
            sessionStorage.removeItem('pending_report_' + successProdId);
            toastr.success('Payment successful! Your report is now ready.');
        }

        // Render View PDF buttons ONLY for items verified as purchased
        @foreach($products as $prod)
            if (localStorage.getItem('purchased_prod_' + '{{ $prod['id'] }}') === 'true') {
                convertBuyToViewPdf('{{ $prod['id'] }}', '{{ addslashes($prod['title']) }}');
            }
        @endforeach
    }

    function addslashes(str) {
        return (str + '').replace(/[\\"']/g, '\\$&').replace(/\u0000/g, '\\0');
    }

    $(document).ready(function() {
        checkPurchasedProducts();

        $('#reportPaymentForm').submit(function(e) {
            e.preventDefault();

            @php
                use Symfony\Component\HttpFoundation\Session\Session;
                $session = new Session();
                $token = $session->get('token');
                $user = authcheck();
                $userId = $user ? $user->id : '';
            @endphp

            let formData = $(this).serialize();
            if ('{{ $userId }}') {
                formData += '&userId={{ $userId }}';
            }

            const submitBtn = $('#paySubmitBtn');
            const prodId = $('#payProdId').val();
            const title = $('#payReportTitle').val();
            const price = $('#payAmount').val();

            submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Redirecting to Razorpay...');

            // Store pending order details in sessionStorage (NOT marked as purchased until payment is successful)
            sessionStorage.setItem('pending_report_' + prodId, JSON.stringify({
                prodId: prodId,
                title: title,
                price: price
            }));

            $.ajax({
                url: "{{ route('user.addpayment', ['token' => $token]) }}",
                type: "POST",
                data: formData,
                success: function(response) {
                    submitBtn.prop('disabled', false).html('<i class="fa-solid fa-lock mr-1"></i> Proceed & Pay ₹' + price);
                    $('#reportPaymentModal').modal('hide');

                    if (response && response.url) {
                        toastr.info('Opening Razorpay Payment Gateway...');
                        // Redirect to Razorpay Gateway page.
                        // Purchase will only be confirmed on payment success callback.
                        window.location.href = response.url;
                    } else {
                        toastr.error('Payment gateway error. Please try again.');
                    }
                },
                error: function(xhr) {
                    submitBtn.prop('disabled', false).html('<i class="fa-solid fa-lock mr-1"></i> Proceed & Pay ₹' + price);
                    $('#reportPaymentModal').modal('hide');
                    toastr.error('Payment process failed. Please try again.');
                }
            });
        });
    });

    function filterProducts() {
        const query = (document.getElementById('searchProductsInput').value || '').toLowerCase().trim();
        const items = document.querySelectorAll('.product-card-col');
        let visibleCount = 0;

        items.forEach(item => {
            const title = (item.getAttribute('data-title') || '').toLowerCase();
            if (query === '' || title.includes(query)) {
                item.classList.remove('d-none');
                visibleCount++;
            } else {
                item.classList.add('d-none');
            }
        });

        const noMsg = document.getElementById('noProductsFound');
        if (noMsg) {
            if (visibleCount === 0) {
                noMsg.classList.remove('d-none');
            } else {
                noMsg.classList.add('d-none');
            }
        }
    }

    function openPdfPreview(reportTitle) {
        const nameEl = document.getElementById('pdfModalReportName');
        if (nameEl) nameEl.innerText = reportTitle;
        $('#pdfPreviewModal').modal('show');
    }
</script>
@endsection


