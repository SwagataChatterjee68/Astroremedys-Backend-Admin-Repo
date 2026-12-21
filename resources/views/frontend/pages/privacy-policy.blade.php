@extends('frontend.layout.master')

@section('seo_meta')
    <title>Privacy Policy - AstroRemedys (Customer &amp; Astrologer Apps)</title>
    <meta name="description" content="Official Privacy Policy for AstroRemedys Customer App, AstroRemedys Astrologer App, and https://astroremedys.com. Learn how we collect, use, share, store, and protect your data." />
    <meta name="robots" content="index, follow" />
    <meta property="og:type" content="website" />
    <meta property="og:title" content="Privacy Policy - AstroRemedys" />
    <meta property="og:description" content="Official Privacy Policy covering the AstroRemedys Customer App, AstroRemedys Astrologer App, and website." />
    <meta property="og:url" content="https://astroremedys.com/privacy-policy" />
    <meta property="og:site_name" content="AstroRemedys" />
    <meta name="twitter:card" content="summary" />
    <meta name="twitter:title" content="Privacy Policy - AstroRemedys" />
    <meta name="twitter:description" content="Official Privacy Policy for AstroRemedys Customer App, Astrologer App, and website." />
    <link rel="canonical" href="https://astroremedys.com/privacy-policy" />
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
                            <i class="fa fa-chevron-right"></i> Privacy Policy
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
                    <div class="card border-0 shadow-sm rounded-3 p-3 p-md-5 bg-white">
                        <div class="border-bottom pb-3 mb-4">
                            <h1 class="h2 font-weight-bold color-off-black mb-2">Privacy Policy</h1>
                            <p class="text-muted mb-2">
                                <strong>Effective Date:</strong> December 10, 2026 &nbsp;|&nbsp;
                                <strong>Applies to:</strong> AstroRemedys Customer App, AstroRemedys Astrologer App, and
                                <a href="https://astroremedys.com">https://astroremedys.com</a>
                            </p>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <a href="https://astroremedys.com/delete-account" class="btn btn-sm btn-outline-danger mr-2 mb-1">
                                    <i class="fa fa-user-times mr-1"></i> Account Deletion Page
                                </a>
                                <a href="mailto:astroremedys5@gmail.com" class="btn btn-sm btn-outline-secondary mb-1">
                                    <i class="fa fa-envelope mr-1"></i> Contact Privacy Support: astroremedys5@gmail.com
                                </a>
                            </div>
                        </div>

                        <div class="policy-content text-dark" style="line-height: 1.75; font-size: 15px;">
                            <p>
                                Welcome to <strong>AstroRemedys</strong>. This Privacy Policy explains how AstroRemedys collects, uses,
                                processes, shares, and stores information when you use the <strong>AstroRemedys Customer App</strong>,
                                the <strong>AstroRemedys Astrologer App</strong>, or our website at
                                <a href="https://astroremedys.com">https://astroremedys.com</a> (collectively, the &ldquo;Platform&rdquo;).
                                By accessing or using the Platform, you acknowledge the practices described in this Privacy Policy.
                            </p>

                            <h2 class="h5 font-weight-bold mt-4 mb-2">1. Information We Collect</h2>

                            <h3 class="h6 font-weight-bold mt-3 mb-1">1.1 Account Details &amp; Contact Information</h3>
                            <ul>
                                <li><strong>Customers:</strong> Name, mobile number, country code, email address (where provided), gender, referral details, and delivery/postal addresses for Astro Shop orders and Puja bookings.</li>
                                <li><strong>Astrologers:</strong> Full name, display name, mobile number, WhatsApp number, email address, gender, date of birth, city, address, country, and profile links.</li>
                            </ul>

                            <h3 class="h6 font-weight-bold mt-3 mb-1">1.2 Mobile Number &amp; OTP Authentication</h3>
                            <p>
                                Both the Customer and Astrologer apps and website use mobile number verification with One-Time Passwords (OTP)
                                delivered via SMS. On the website, Google/Firebase sign-in may also be used where available. We generate
                                authentication session tokens to keep you signed in securely.
                            </p>

                            <h3 class="h6 font-weight-bold mt-3 mb-1">1.3 Profile Information &amp; Photographs</h3>
                            <p>
                                We store profile photographs uploaded by customers and astrologers, as well as additional gallery images
                                or promotional media uploaded by astrologers for their public profiles.
                            </p>

                            <h3 class="h6 font-weight-bold mt-3 mb-1">1.4 Date, Time, Place of Birth &amp; Kundli Data</h3>
                            <p>
                                To generate Kundlis, Kundli Matching reports, daily horoscopes, astrology reports, and consultation intake forms,
                                we collect birth date, birth time, birth place, gender, and geocoded latitude/longitude coordinates.
                                Where you enter birth details of a partner or another person (for example, for Kundli Matching), you confirm
                                that you have their permission to share those details for generating the requested astrological report.
                            </p>

                            <h3 class="h6 font-weight-bold mt-3 mb-1">1.5 Face &amp; Palm Images (AI Reading Features)</h3>
                            <p>
                                If you use AI Face Reading or AI Palm Reading, we collect and store the face photograph and left/right palm
                                images you upload in order to process and deliver your reading results.
                            </p>

                            <h3 class="h6 font-weight-bold mt-3 mb-1">1.6 Chat Messages, Calls, Consultations &amp; Reviews</h3>
                            <ul>
                                <li><strong>Human Chat:</strong> Messages exchanged between customers and astrologers are stored in our database and synchronized through real-time messaging infrastructure so both parties can view consultation history.</li>
                                <li><strong>AI Chat:</strong> Messages exchanged with AI Astrologers, session metadata, and session history are stored so you can access your past AI Chat conversations.</li>
                                <li><strong>Audio &amp; Video Calls:</strong> We store call session metadata (participants, start/end times, duration, charges, and call channel tokens). <strong>Audio and video call recordings are not stored on AstroRemedys servers.</strong></li>
                                <li><strong>Bookings &amp; Reviews:</strong> Consultation bookings, Puja orders, Reiki bookings, and any ratings or written reviews you submit.</li>
                            </ul>

                            <h3 class="h6 font-weight-bold mt-3 mb-1">1.7 Wallet, Recharge &amp; Transaction Information</h3>
                            <p>
                                We maintain records of your wallet balance, wallet recharges, cashback credits, service deductions,
                                Astro Shop / Puja / Reiki / Consultation orders, GST/invoice amounts, and payment gateway references
                                (such as payment ID, order ID, signature, and status).
                                <strong>AstroRemedys does not store your credit/debit card numbers, CVV, or UPI PINs;</strong>
                                payment credentials are processed directly by the payment gateway.
                            </p>

                            <h3 class="h6 font-weight-bold mt-3 mb-1">1.8 Device Information, Notification Tokens &amp; Server Logs</h3>
                            <p>
                                When you use our apps, we collect device and notification metadata including device ID, app ID,
                                device manufacturer, device model, app version, Firebase Cloud Messaging (FCM) tokens, and OneSignal
                                subscription IDs to deliver incoming chat, call, and service alerts. Our web servers also record
                                standard access logs (IP address, browser user agent, and requested URLs) for operations and troubleshooting.
                            </p>

                            <h3 class="h6 font-weight-bold mt-3 mb-1">1.9 Astrologer KYC, Bank &amp; Payout Information</h3>
                            <p>
                                For Astrologers, we collect identity, tax, and payout information required for onboarding and earnings payouts,
                                including Aadhaar number and front/back images, PAN number and PAN card image, GST number (if applicable),
                                certificates, bank name, branch, account type, account number, account holder name, IFSC code, UPI ID,
                                and withdrawal request records.
                            </p>

                            <h2 class="h5 font-weight-bold mt-4 mb-2">2. How We Use Your Information</h2>
                            <ul>
                                <li>To authenticate your account and verify your mobile number via OTP.</li>
                                <li>To connect customers with astrologers for chat, audio calls, video calls, consultations, Puja, and Reiki bookings.</li>
                                <li>To generate Kundlis, horoscopes, astrological reports, and AI-powered chat, face, and palm readings.</li>
                                <li>To process wallet recharges, service billing, cashback, order fulfillment, and astrologer payouts.</li>
                                <li>To send real-time incoming call/chat alerts and service notifications.</li>
                                <li>To provide customer support, resolve disputes, prevent misuse, and comply with legal and tax obligations.</li>
                            </ul>

                            <h2 class="h5 font-weight-bold mt-4 mb-2">3. Third-Party Service Providers &amp; Data Sharing</h2>
                            <p>
                                We share only the data necessary with third-party service providers that power Platform features:
                            </p>
                            <ul>
                                <li><strong>SMS &amp; OTP Delivery (Fast2SMS):</strong> Mobile number and OTP code for login verification.</li>
                                <li><strong>Push Notifications &amp; Real-Time State (Google Firebase FCM/Firestore, OneSignal):</strong> Notification tokens, call/chat status metadata, and alert payloads.</li>
                                <li><strong>Audio/Video Calling (Agora, Exotel):</strong> Channel tokens and call routing metadata (and phone numbers where phone-bridge calling is used).</li>
                                <li><strong>AI Services (Google Gemini, OpenAI):</strong> Chat prompts, birth details/coordinates, and uploaded face/palm images submitted to AI Chat or AI Vision features to generate automated responses.</li>
                                <li><strong>Astrology &amp; Location APIs (Vedika, Jyotisham, AstrologyAPI, Google Maps):</strong> Birth date, time, place, and place-search queries for astrological calculations and geocoding.</li>
                                <li><strong>Payment Gateways (Razorpay and configured gateways):</strong> Order amount, payment reference, and transaction verification data.</li>
                                <li><strong>Cloud Storage &amp; Translation (AWS S3 / Google Cloud Storage where enabled, Google Translate):</strong> Uploaded media/documents and content translation.</li>
                            </ul>
                            <p>
                                We do not sell your personal information to third parties. Information may also be disclosed if required by law,
                                court order, or government authority.
                            </p>

                            <h2 class="h5 font-weight-bold mt-4 mb-2">4. Data Storage &amp; Security</h2>
                            <p>
                                Your data is stored in our application databases and configured cloud storage/service providers, with HTTPS
                                used for web and API communications, hashed credentials where passwords are used, and token-based access
                                controls for authenticated endpoints. While we work to protect your personal data, no method of electronic
                                transmission or storage is completely secure, and we cannot guarantee absolute security.
                            </p>

                            <h2 class="h5 font-weight-bold mt-4 mb-2">5. Data Retention</h2>
                            <p>
                                We retain your account, profile, consultation, and chat information for as long as your account remains active
                                or as needed to provide the Platform&rsquo;s services. Financial, wallet, payout, GST, and payment transaction
                                records are retained for as long as required under applicable Indian tax, accounting, and regulatory laws.
                            </p>

                            <h2 class="h5 font-weight-bold mt-4 mb-2">6. Account Deletion &amp; Your Rights</h2>
                            <p>
                                You may request access to, correction of, or deletion of your account and personal information at any time.
                                For detailed instructions covering both <strong>Customer</strong> and <strong>Astrologer</strong> accounts—including
                                what data is deleted and what financial/legal records must be retained—please visit our dedicated
                                <a href="https://astroremedys.com/delete-account"><strong>Account Deletion page</strong></a>
                                or email us at <a href="mailto:astroremedys5@gmail.com"><strong>astroremedys5@gmail.com</strong></a>.
                            </p>

                            <h2 class="h5 font-weight-bold mt-4 mb-2">7. Children&rsquo;s Privacy</h2>
                            <p>
                                AstroRemedys is intended for users aged 18 years and older. We do not knowingly collect personal
                                information from individuals under 18 without verifiable parental or guardian consent. If you believe
                                a minor has shared personal data with us, please contact
                                <a href="mailto:astroremedys5@gmail.com">astroremedys5@gmail.com</a> so we can review and remove it.
                            </p>

                            <h2 class="h5 font-weight-bold mt-4 mb-2">8. Changes to This Privacy Policy</h2>
                            <p>
                                We may update this Privacy Policy from time to time to reflect changes in our services, legal requirements,
                                or data practices. Any updates will be published on this page with a revised Effective Date.
                            </p>

                            <h2 class="h5 font-weight-bold mt-4 mb-2">9. Contact Us</h2>
                            <p class="mb-0">
                                For any privacy questions, data requests, or grievances regarding the AstroRemedys Customer App,
                                AstroRemedys Astrologer App, or website, please contact us at:<br>
                                <strong>Email:</strong> <a href="mailto:astroremedys5@gmail.com">astroremedys5@gmail.com</a><br>
                                <strong>Website:</strong> <a href="https://astroremedys.com">https://astroremedys.com</a><br>
                                <strong>Account Deletion Requests:</strong> <a href="https://astroremedys.com/delete-account">https://astroremedys.com/delete-account</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
