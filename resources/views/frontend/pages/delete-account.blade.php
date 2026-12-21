@extends('frontend.layout.master')

@section('seo_meta')
    <title>Delete Account - AstroRemedys (Customer &amp; Astrologer)</title>
    <meta name="description" content="Delete your AstroRemedys Customer or Astrologer account directly using mobile OTP verification, or review what data is deleted and retained." />
    <meta name="robots" content="index, follow" />
    <meta property="og:type" content="website" />
    <meta property="og:title" content="Delete Account - AstroRemedys" />
    <meta property="og:description" content="Public account deletion with mobile OTP verification for AstroRemedys Customer and Astrologer accounts." />
    <meta property="og:url" content="https://astroremedys.com/delete-account" />
    <meta property="og:site_name" content="AstroRemedys" />
    <meta name="twitter:card" content="summary" />
    <meta name="twitter:title" content="Delete Account - AstroRemedys" />
    <meta name="twitter:description" content="Public account deletion with mobile OTP verification for AstroRemedys Customer and Astrologer accounts." />
    <link rel="canonical" href="https://astroremedys.com/delete-account" />
@endsection

@section('content')
    <div class="pt-1 pb-1 bg-red d-md-block astroway-breadcrumb">
        <div class="container">
            <div class="row afterLoginDisplay">
                <div class="col-md-12 d-flex align-items-center">
                    <span style="text-transform: capitalize;">
                        <span class="text-white breadcrumbs">
                            <a href="{{ route('front.home') }}" style="color:white;text-decoration:none">
                                <i class="fa fa-home font-18"></i>
                            </a>
                            <i class="fa fa-chevron-right"></i> Delete Account
                        </span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="ds-head-body py-4 py-md-5" style="background-color: #FFFDF5;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10 col-md-12">
                    <div class="card border-0 shadow-sm rounded-3 p-3 p-md-5 bg-white mb-4">
                        <div class="border-bottom pb-3 mb-4">
                            <h1 class="h2 font-weight-bold color-off-black mb-2">Account &amp; Data Deletion</h1>
                            <p class="text-muted mb-2">
                                Delete your <strong>AstroRemedys Customer</strong> or <strong>AstroRemedys Astrologer</strong> account below without signing in,
                                using mobile number + OTP verification.
                            </p>
                            <div class="d-flex flex-wrap mt-2">
                                <a href="https://astroremedys.com/privacy-policy" class="btn btn-sm btn-outline-secondary mr-2 mb-1">
                                    <i class="fa fa-shield-alt mr-1"></i> View Privacy Policy
                                </a>
                                <a href="mailto:astroremedys5@gmail.com?subject=Account%20Deletion%20Support%20-%20AstroRemedys" class="btn btn-sm btn-outline-danger mb-1">
                                    <i class="fa fa-envelope mr-1"></i> Support: astroremedys5@gmail.com
                                </a>
                            </div>
                        </div>

                        <!-- Public OTP Account Deletion Box (No Login Required) -->
                        <div class="card border border-danger rounded-3 p-3 p-md-4 mb-4" style="background-color: #FFF8F8;">
                            <h2 class="h4 font-weight-bold text-danger mb-2">
                                <i class="fa fa-mobile-alt mr-2"></i>Delete Your Account via Mobile OTP
                            </h2>
                            <p class="text-secondary mb-3" style="font-size: 14px;">
                                Enter your registered mobile number, verify the OTP sent to your phone, and complete the confirmation prompts to permanently delete your account.
                            </p>

                            <div id="publicDeleteAlert" class="alert d-none" role="alert"></div>

                            <!-- Step 1: Mobile & Account Type -->
                            <div id="publicDeleteStep1">
                                <div class="row">
                                    <div class="col-md-5 mb-3">
                                        <label for="delAccountType" class="font-weight-bold" style="font-size: 14px;">Account Type</label>
                                        <select id="delAccountType" class="form-control">
                                            <option value="customer">Customer Account</option>
                                            <option value="astrologer">Astrologer Account</option>
                                        </select>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label for="delContactNo" class="font-weight-bold" style="font-size: 14px;">Registered Mobile Number</label>
                                        <input type="tel" id="delContactNo" class="form-control" maxlength="10" placeholder="Enter 10-digit mobile number" inputmode="numeric" />
                                    </div>
                                </div>
                                <button type="button" id="sendDeleteOtpBtn" class="btn btn-danger font-weight-bold">
                                    <i class="fa fa-paper-plane mr-1"></i> Send OTP
                                </button>
                            </div>

                            <!-- Step 2: Verify OTP -->
                            <div id="publicDeleteStep2" class="d-none mt-3 pt-3 border-top">
                                <div class="row align-items-end">
                                    <div class="col-md-6 mb-3 mb-md-0">
                                        <label for="delOtpInput" class="font-weight-bold" style="font-size: 14px;">Enter 6-Digit OTP</label>
                                        <input type="text" id="delOtpInput" class="form-control" maxlength="6" placeholder="Enter 6-digit OTP" inputmode="numeric" />
                                    </div>
                                    <div class="col-md-6">
                                        <button type="button" id="verifyDeleteOtpBtn" class="btn btn-dark font-weight-bold mr-2">
                                            <i class="fa fa-check-circle mr-1"></i> Verify OTP
                                        </button>
                                        <button type="button" id="resendDeleteOtpBtn" class="btn btn-outline-secondary">
                                            Resend OTP
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Step 3: Proceed to 3-Step Confirmation -->
                            <div id="publicDeleteStep3" class="d-none mt-3 pt-3 border-top">
                                <p class="font-weight-bold text-dark mb-2" style="font-size: 14px;">
                                    <i class="fa fa-check text-success mr-1"></i> Mobile number verified. Click below to confirm permanent account deletion:
                                </p>
                                <button type="button" id="startTripleConfirmBtn" class="btn btn-danger font-weight-bold">
                                    <i class="fa fa-trash-alt mr-1"></i> Permanently Delete Account
                                </button>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Customer Account Deletion -->
                            <div class="col-md-6 mb-4 mb-md-0">
                                <div class="card h-100 border rounded-3 p-3 p-md-4" style="background-color: #FFFDF9;">
                                    <h2 class="h4 font-weight-bold color-off-black mb-3">
                                        <i class="fa fa-user mr-2 text-danger"></i>Customer Account Deletion
                                    </h2>

                                    <h3 class="h6 font-weight-bold mt-2">How to Delete Your Account</h3>
                                    <ol style="font-size: 14px; line-height: 1.7;" class="pl-3">
                                        <li>Use the <strong>Mobile OTP</strong> form above on this public page (no login required), or sign in and go to <strong>My Account &rarr; Delete Account</strong>.</li>
                                        <li>Verify the OTP sent to your registered mobile number and confirm the deletion prompts.</li>
                                        <li>Selecting <strong>Cancel</strong> at any step aborts deletion without changing any data.</li>
                                    </ol>
                                    <p style="font-size: 14px; line-height: 1.7;">
                                        For support, email
                                        <a href="mailto:astroremedys5@gmail.com?subject=Customer%20Account%20Deletion%20Request%20-%20AstroRemedys"><strong>astroremedys5@gmail.com</strong></a>.
                                    </p>

                                    <h3 class="h6 font-weight-bold mt-3">Data Deleted or Anonymized</h3>
                                    <ul style="font-size: 14px; line-height: 1.7;" class="pl-3">
                                        <li>Customer profile PII (name, email, mobile number, gender, profile photo) and login credentials.</li>
                                        <li>Saved birth details, Kundli profiles, Kundli matchings, and consultation intake forms.</li>
                                        <li>Uploaded face and palm reading images and AI chat sessions/messages.</li>
                                        <li>Saved delivery addresses, blocked lists, and device push notification tokens.</li>
                                        <li>All active sessions and authentication tokens are invalidated; you cannot log in to the deleted account again.</li>
                                    </ul>

                                    <h3 class="h6 font-weight-bold mt-3">Records Retained &amp; Future Registration</h3>
                                    <ul style="font-size: 14px; line-height: 1.7;" class="pl-3 mb-3">
                                        <li>Wallet transactions, payment references, GST/invoices, and completed Astro Shop, Puja, Reiki, Consultation, and Call records are retained as required for financial, accounting, and legal compliance.</li>
                                        <li>You may register a new account in the future using the same mobile number, subject to existing registration rules.</li>
                                    </ul>

                                    <div class="mt-auto pt-2">
                                        <a href="mailto:astroremedys5@gmail.com?subject=Customer%20Account%20Deletion%20Support%20-%20AstroRemedys&body=Registered%20Mobile%20Number%3A%20%0AFull%20Name%3A%20%0ARequest%3A%20I%20need%20assistance%20deleting%20my%20AstroRemedys%20Customer%20account."
                                           class="btn btn-danger btn-block">
                                            <i class="fa fa-envelope mr-1"></i> Contact Support for Customer Deletion
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Astrologer Account Deletion -->
                            <div class="col-md-6">
                                <div class="card h-100 border rounded-3 p-3 p-md-4" style="background-color: #FFFDF9;">
                                    <h2 class="h4 font-weight-bold color-off-black mb-3">
                                        <i class="fa fa-star mr-2 text-warning"></i>Astrologer Account Deletion
                                    </h2>

                                    <h3 class="h6 font-weight-bold mt-2">How to Delete Your Account</h3>
                                    <ol style="font-size: 14px; line-height: 1.7;" class="pl-3">
                                        <li>Use the <strong>Mobile OTP</strong> form above (select <em>Astrologer Account</em>), or sign in and go to <strong>My Account / Profile Settings &rarr; Delete Account</strong>.</li>
                                        <li>Verify the OTP sent to your registered mobile number and confirm the deletion prompts.</li>
                                        <li>Selecting <strong>Cancel</strong> at any step aborts deletion without changing any data.</li>
                                    </ol>
                                    <p style="font-size: 14px; line-height: 1.7;">
                                        For support, email
                                        <a href="mailto:astroremedys5@gmail.com?subject=Astrologer%20Account%20Deletion%20Request%20-%20AstroRemedys"><strong>astroremedys5@gmail.com</strong></a>.
                                    </p>

                                    <h3 class="h6 font-weight-bold mt-3">Profile &amp; KYC Data Deleted or Anonymized</h3>
                                    <ul style="font-size: 14px; line-height: 1.7;" class="pl-3">
                                        <li>Public astrologer profile, bio, social links, availability, stories, and service listings.</li>
                                        <li>Personal and KYC fields (Aadhaar, PAN, GST, bank account, IFSC, UPI, profile/document photos) are deleted or anonymized as legally permitted.</li>
                                        <li>Device notification tokens, active sessions, and authentication tokens are invalidated; you cannot log in to the deleted account again.</li>
                                    </ul>

                                    <h3 class="h6 font-weight-bold mt-3">Pending Withdrawals, Bookings &amp; Retained Records</h3>
                                    <ul style="font-size: 14px; line-height: 1.7;" class="pl-3 mb-3">
                                        <li>Pending withdrawals, active bookings, or pending/confirmed bookings do <strong>not</strong> block your account deletion.</li>
                                        <li>Outstanding withdrawal, payout, payment, call, and booking records are preserved so authorized administrators can process and reconcile them for legal and accounting compliance.</li>
                                        <li>You may register a new account in the future using the same mobile number, subject to existing registration rules.</li>
                                    </ul>

                                    <div class="mt-auto pt-2">
                                        <a href="mailto:astroremedys5@gmail.com?subject=Astrologer%20Account%20Deletion%20Support%20-%20AstroRemedys&body=Registered%20Mobile%20Number%3A%20%0AAstrologer%20Name%3A%20%0ARequest%3A%20I%20need%20assistance%20deleting%20my%20AstroRemedys%20Astrologer%20account."
                                           class="btn btn-dark btn-block">
                                            <i class="fa fa-envelope mr-1"></i> Contact Support for Astrologer Deletion
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-light border mt-4 mb-0" style="font-size: 14px;">
                            <strong>Need assistance?</strong> Contact AstroRemedys Support at
                            <a href="mailto:astroremedys5@gmail.com">astroremedys5@gmail.com</a> or review our
                            <a href="https://astroremedys.com/privacy-policy">Privacy Policy</a>.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    (function () {
        const csrfToken = $('meta[name="csrf-token"]').attr('content');
        let verifiedOtpToken = null;
        let verifiedPhone = null;
        let verifiedAccountType = null;

        function showAlert(type, message) {
            const box = $('#publicDeleteAlert');
            box.removeClass('d-none alert-success alert-danger alert-warning alert-info')
               .addClass('alert-' + type)
               .text(message);
        }

        function sendOtp() {
            const contactNo = ($('#delContactNo').val() || '').trim();
            const accountType = $('#delAccountType').val();

            if (!/^[6-9][0-9]{9}$/.test(contactNo)) {
                showAlert('danger', 'Please enter a valid 10-digit mobile number.');
                return;
            }

            $('#sendDeleteOtpBtn, #resendDeleteOtpBtn').prop('disabled', true);

            $.ajax({
                url: "{{ route('front.publicDeleteAccount.sendOtp') }}",
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                data: { contactNo: contactNo, accountType: accountType },
                success: function (res) {
                    showAlert('success', res.message || 'OTP sent to your registered mobile number.');
                    $('#publicDeleteStep2').removeClass('d-none');
                    $('#publicDeleteStep3').addClass('d-none');
                    verifiedOtpToken = null;
                },
                error: function (e) {
                    const msg = (e.responseJSON && e.responseJSON.message) ? e.responseJSON.message : 'Unable to send OTP. Please try again.';
                    showAlert('danger', msg);
                },
                complete: function () {
                    $('#sendDeleteOtpBtn, #resendDeleteOtpBtn').prop('disabled', false);
                }
            });
        }

        $('#sendDeleteOtpBtn, #resendDeleteOtpBtn').on('click', sendOtp);

        $('#verifyDeleteOtpBtn').on('click', function () {
            const contactNo = ($('#delContactNo').val() || '').trim();
            const accountType = $('#delAccountType').val();
            const otp = ($('#delOtpInput').val() || '').trim();

            if (!/^[0-9]{6}$/.test(otp)) {
                showAlert('danger', 'Please enter the 6-digit OTP.');
                return;
            }

            $('#verifyDeleteOtpBtn').prop('disabled', true);

            $.ajax({
                url: "{{ route('front.publicDeleteAccount.verifyOtp') }}",
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                data: { contactNo: contactNo, accountType: accountType, otp: otp },
                success: function (res) {
                    verifiedOtpToken = res.otp_token;
                    verifiedPhone = contactNo;
                    verifiedAccountType = accountType;
                    showAlert('info', res.message || 'OTP verified. Complete the confirmations below to delete your account.');
                    $('#publicDeleteStep3').removeClass('d-none');
                },
                error: function (e) {
                    const msg = (e.responseJSON && e.responseJSON.message) ? e.responseJSON.message : 'Invalid OTP. Please try again.';
                    showAlert('danger', msg);
                },
                complete: function () {
                    $('#verifyDeleteOtpBtn').prop('disabled', false);
                }
            });
        });

        $('#startTripleConfirmBtn').on('click', async function () {
            if (!verifiedOtpToken) {
                showAlert('danger', 'Please verify your OTP first.');
                return;
            }

            const steps = [
                {
                    title: 'Confirmation 1 of 3',
                    text: 'Are you sure you want to delete your AstroRemedys account? Your personal profile and data will be permanently removed or anonymized.',
                    confirmButtonText: 'Yes, Continue'
                },
                {
                    title: 'Confirmation 2 of 3',
                    text: 'You will no longer be able to log in to this deleted account, and all active sessions will be terminated. Required financial and legal records will be retained.',
                    confirmButtonText: 'Yes, I Understand'
                },
                {
                    title: 'Final Confirmation (3 of 3)',
                    text: 'Are you sure you want to permanently delete your account now? This action cannot be undone.',
                    confirmButtonText: 'Yes, Delete My Account'
                }
            ];

            for (const step of steps) {
                const res = await Swal.fire({
                    title: step.title,
                    text: step.text,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: step.confirmButtonText,
                    cancelButtonText: 'Cancel'
                });

                if (!res.isConfirmed) {
                    showAlert('info', 'Account deletion cancelled. No changes were made.');
                    return;
                }
            }

            $('#startTripleConfirmBtn').prop('disabled', true);

            $.ajax({
                url: "{{ route('front.publicDeleteAccount.confirm') }}",
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                data: {
                    contactNo: verifiedPhone,
                    accountType: verifiedAccountType,
                    otp_token: verifiedOtpToken,
                    confirmations: 3
                },
                success: function (res) {
                    verifiedOtpToken = null;
                    $('#publicDeleteStep1, #publicDeleteStep2, #publicDeleteStep3').addClass('d-none');
                    showAlert('success', res.message || 'Your account has been permanently deleted.');
                    Swal.fire({
                        title: 'Account Deleted',
                        text: res.message || 'Your account has been permanently deleted.',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    });
                },
                error: function (e) {
                    const msg = (e.responseJSON && e.responseJSON.message) ? e.responseJSON.message : 'Unable to delete account. Please try again.';
                    showAlert('danger', msg);
                    $('#startTripleConfirmBtn').prop('disabled', false);
                }
            });
        });
    })();
</script>
@endsection
