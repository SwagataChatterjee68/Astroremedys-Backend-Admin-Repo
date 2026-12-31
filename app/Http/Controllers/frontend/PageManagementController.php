<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\Contactus;
use App\Models\Page;
class PageManagementController extends Controller
{

    public function privacyPolicy(Request $request)
	{
        return view('frontend.pages.privacy-policy');
	}

    public function deleteAccountPage(Request $request)
    {
        return view('frontend.pages.delete-account');
    }

    public function termscondition(Request $request)
	{

        try {

            $terms=DB::table('pages')->where('type','terms')->first();
            return view('frontend.pages.terms-condition',compact('terms'));
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
	}

    #--------------------------------------------------------------------------------------------------------------------------------------

    public function astrologerPrivacyPolicy(Request $request)
	{

        try {

            $privacy=DB::table('pages')->where('type','astrologerPrivacy')->first();
            return view('frontend.pages.astrologer-privacy-policy',compact('privacy'));
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
	}



    #---------------------------------------------------------------------------------------------------------------------------------

    public function astrologerTermsCondition(Request $request)
	{

        try {

            $terms=DB::table('pages')->where('type','astrologerTerms')->first();
            return view('frontend.pages.astrologer-terms-condition',compact('terms'));
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
	}


    #------------------------------------------------------------------------------------------------------------------------------------------

     public function privacyPolicyApp(Request $request)
	{

        try {

            $privacy=DB::table('pages')->where('type','privacy')->first();
            return view('frontend.pages.privacy-policy-app',compact('privacy'));
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
	}

	 #------------------------------------------------------------------------------------------------------------------------------------------
     public function refundPolicyApp(Request $request)
     {

         try {

             $refundpolicy=DB::table('pages')->where('type','refundpolicy')->first();
             return view('frontend.pages.refund-policy-app',compact('refundpolicy'));
         } catch (\Exception$e) {
             return response()->json([
                 'error' => false,
                 'message' => $e->getMessage(),
                 'status' => 500,
             ], 500);
         }
     }

      #------------------------------------------------------------------------------------------------------------------------------------------

	 public function termsconditionforapp(Request $request)
	{

        try {

            $terms=DB::table('pages')->where('type','terms')->first();
            return view('frontend.pages.terms-condition-app',compact('terms'));
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
	}

	  #------------------------------------------------------------------------------------------------------------------------------------------

    public function aboutus(Request $request)
	{

        try {

            $aboutus=DB::table('pages')->where('type','aboutus')->first();
            return view('frontend.pages.aboutus',compact('aboutus'));
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
	}


    #-------------------------------------------------------------------------------------------------------------------------

    public function refundPolicy(Request $request)
	{

        try {

            $refundpolicy=DB::table('pages')->where('type','refundpolicy')->first();
            return view('frontend.pages.refund-policy',compact('refundpolicy'));
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
	}


    #-------------------------------------------------------------------------------------------------------------------------
    public function contactUS(Request $request)
    {
        try {
            $sitenumber = DB::table('systemflag')
                ->where('name', 'sitenumber')
                ->value('value');

            $siteemail = DB::table('systemflag')
                ->where('name', 'siteemail')
                ->value('value');

            $siteaddress = DB::table('systemflag')
                ->where('name', 'siteaddress')
                ->value('value');

                $appName = DB::table('systemflag')
            ->where('name', 'AppName')
            ->select('value')
            ->first();


            return view('frontend.pages.contact', compact('sitenumber', 'siteemail', 'siteaddress','appName'));
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    #-------------------------------------------------------------------------------------------------------------------------
    public function SavecontactUS(Request $request)
    {
        $request->validate([
            'contact_name' => 'required',
            'contact_email' => 'required|email',
            'contact_message' => 'required',
        ]);

        ContactUs::create([
            'contact_name' => $request->contact_name,
            'contact_email' => $request->contact_email,
            'contact_message' => $request->contact_message,
        ]);

        return response()->json(['success' => 'Form submitted successfully!'], 200);
    }



    #-------------------------------------------------------------------------------------------------------------------------

    public function astrologerprivacyPolicyApp(Request $request)
	{

        try {

            $privacy=DB::table('pages')->where('type','astrologerPrivacy')->first();
            return view('frontend.astrologers.pages.privacy-policy-app',compact('privacy'));
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
	}

    public function astrologertermsconditionforapp(Request $request)
	{

        try {

            $terms=DB::table('pages')->where('type','astrologerTerms')->first();
            return view('frontend.astrologers.pages.terms-condition-app',compact('terms'));
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
	}

    public function show($slug)
    {
        $page = Page::where('type', $slug)->where('isActive', 1)->first();

        if (!$page) {
            abort(404, 'Page not found.');
        }

        return view('frontend.pages.allpagesdata', compact('page'));
    }

    public function astroEducation(Request $request)
    {
        try {
            $courses = \App\Models\Course::with('category')->where('isActive', 1)->get();
            return view('frontend.pages.astro-education', compact('courses'));
        } catch (\Exception $e) {
            return view('frontend.pages.astro-education', ['courses' => collect([])]);
        }
    }

    public function astrologyReport(Request $request)
    {
        try {
            $reportTypes = \App\Models\UserModel\ReportType::where('isActive', 1)->get();
            $userReports = [];
            if (authcheck()) {
                $session = new \Symfony\Component\HttpFoundation\Session\Session();
                $token = $session->get('token');
                $getUserById = \Illuminate\Support\Facades\Http::withoutVerifying()->post(url('/') . '/api/getUserById', [
                    'userId' => authcheck()['id'],
                    'token' => $token,
                ])->json();
                $userReports = $getUserById['recordList'][0]['reportRequest']['reportHistory'] ?? [];
            }
            $selectedCategory = strtolower($request->get('category', $request->get('type', $request->get('s', 'kundli'))));
            return view('frontend.pages.astrology-report', compact('reportTypes', 'userReports', 'selectedCategory'));
        } catch (\Exception $e) {
            return view('frontend.pages.astrology-report', ['reportTypes' => collect([]), 'userReports' => [], 'selectedCategory' => 'kundli']);
        }
    }

    public function consultationServices(Request $request)
    {
        try {
            $categories = DB::table('astrologer_types')
                ->where('isActive', 1)
                ->where('show_in_consultation', 1)
                ->get();
            return view('frontend.pages.consultation-services', compact('categories'));
        } catch (\Exception $e) {
            return view('frontend.pages.consultation-services', ['categories' => collect([])]);
        }
    }

    public function consultationDetails(Request $request, $slug = null)
    {
        try {
            $serviceName = $request->query('service');
            if (!$serviceName && $slug) {
                $serviceName = ucwords(str_replace('-', ' ', $slug));
            }
            if (!$serviceName) {
                $serviceName = 'Vedic Astrology';
            }

            $detailsMap = [
                'Vedic Astrology' => [
                    'tag' => 'VERIFIED VEDIC ASTROLOGY',
                    'sub' => 'Traditional Vedic astrological insights, natal chart analysis, and planetary guidance.',
                    'about' => 'Vedic Astrology (Jyotish) uses ancient planetary calculations to analyze your birth chart (Kundli), dasha periods, and planetary transits for life guidance and effective remedies.'
                ],
                'Nadi Astrology' => [
                    'tag' => 'VERIFIED NADI ASTROLOGY',
                    'sub' => 'Accurate leaf reading & ancient Nadi astrological predictions for your past, present, and future.',
                    'about' => 'Nadi Astrology relies on ancient palm leaf inscriptions written by divine sages to reveal precise details about your destiny, karmic patterns, and life events.'
                ],
                'Kundli Matching' => [
                    'tag' => 'VERIFIED MATCHMAKING',
                    'sub' => 'In-depth Ashta Koota marriage compatibility and Ashtakvarga Kundali matching.',
                    'about' => 'Kundli Matching analyzes Guna Milan, Manglik Dosha, and planetary alignments of both partners to ensure a harmonious, peaceful, and prosperous marital life.'
                ],
                'Numerology' => [
                    'tag' => 'VERIFIED NUMEROLOGY',
                    'sub' => 'Life path number, name correction, and numerical destiny analysis.',
                    'about' => 'Numerology examines the vibrational frequency of numbers associated with your birth date and name to guide key life choices, career paths, and relationship timing.'
                ],
                'Tarot Reading' => [
                    'tag' => 'VERIFIED TAROT READING',
                    'sub' => 'Intuitive card spreads for immediate clarity on love, career, and personal decisions.',
                    'about' => 'Tarot Reading uses sacred archetypal imagery to provide deep intuitive insights, answer pressing questions, and illuminate your current path.'
                ],
                'Vastu Consultation' => [
                    'tag' => 'VERIFIED VASTU CONSULTATION',
                    'sub' => 'Architectural direction alignment & energy balancing for home and workspace.',
                    'about' => 'Vastu Consultation aligns your living and work spaces with natural cosmic elements to bring prosperity, health, and positive energy.'
                ],
                'Vastu' => [
                    'tag' => 'VERIFIED VASTU CONSULTATION',
                    'sub' => 'Architectural direction alignment & energy balancing for home and workspace.',
                    'about' => 'Vastu Consultation aligns your living and work spaces with natural cosmic elements to bring prosperity, health, and positive energy.'
                ],
                'Lal Kitab Astrology' => [
                    'tag' => 'VERIFIED LAL KITAB',
                    'sub' => 'Simple, quick, and powerful remedies for planetary doshas and life troubles.',
                    'about' => 'Lal Kitab offers unique astrological insights and practical, affordable everyday remedies to neutralize negative planetary impacts without complex rituals.'
                ],
                'Prashna Kundali' => [
                    'tag' => 'VERIFIED PRASHNA ASTROLOGY',
                    'sub' => 'Horary astrology & immediate answers to specific burning questions.',
                    'about' => 'Prashna Kundali derives accurate answers based on the exact moment a question is asked, offering clarity when exact birth details are unavailable.'
                ],
                'Prashana' => [
                    'tag' => 'VERIFIED PRASHNA ASTROLOGY',
                    'sub' => 'Horary astrology & immediate answers to specific burning questions.',
                    'about' => 'Prashna Kundali derives accurate answers based on the exact moment a question is asked, offering clarity when exact birth details are unavailable.'
                ],
                'Mobile Number Numerology' => [
                    'tag' => 'VERIFIED NUMEROLOGY',
                    'sub' => 'Mobile number alignment & lucky digit analysis for business and personal growth.',
                    'about' => 'Mobile Number Numerology analyzes the total energy sum of your phone digits to ensure your daily communication frequency aligns with luck and success.'
                ],
                'Reiki Healing' => [
                    'tag' => 'VERIFIED ENERGY HEALING',
                    'sub' => 'Holistic energy clearing, chakra balancing, and spiritual wellness.',
                    'about' => 'Reiki Healing channels gentle universal life-force energy to remove physical and emotional blockages, promoting deep healing and peace.'
                ],
                'Wristwatch Analysis' => [
                    'tag' => 'VERIFIED WRISTWATCH ANALYSIS',
                    'sub' => 'Subconscious habit & personality reading through watch selection and wear style.',
                    'about' => 'Wristwatch Analysis evaluates dial shapes, strap materials, and colors to diagnose mindset patterns and optimize personal energy flow.'
                ],
                'Signature Analysis' => [
                    'tag' => 'VERIFIED GRAPHOLOGY',
                    'sub' => 'Handwriting & signature transformation for confidence, wealth attraction, and success.',
                    'about' => 'Signature Analysis decodes your signature stroke patterns to unlock hidden confidence, overcome self-limiting beliefs, and attract success.'
                ],
                'Palmistry' => [
                    'tag' => 'VERIFIED PALMISTRY',
                    'sub' => 'Hand line analysis and palm reading for life path, health, and career insights.',
                    'about' => 'Palmistry reading analyzes lines, mounts, and shapes of your hands to uncover personality traits, health indicators, and future possibilities.'
                ],
                'Psychic Reading' => [
                    'tag' => 'VERIFIED PSYCHIC CONSULTATION',
                    'sub' => 'Intuitive spiritual guidance, aura reading, and higher guidance.',
                    'about' => 'Psychic Reading connects with spiritual intuition and higher awareness to offer guidance on unresolved matters and future life directions.'
                ],
                'Life Coach' => [
                    'tag' => 'VERIFIED CONSULTATION',
                    'sub' => 'Personalized 1-on-1 Astrological Consultation for personal growth, mind clarity, and life guidance.',
                    'about' => 'Life Coach consultation channels specialized astrological wisdom and personal empowerment techniques to help you gain clarity, overcome obstacles, and achieve your personal and professional goals with confidence.'
                ],
                'Psychologist' => [
                    'tag' => 'VERIFIED CONSULTATION',
                    'sub' => 'Professional 1-on-1 mental wellness, emotional counseling, and psychological guidance.',
                    'about' => 'Psychological consultation offers a safe, confidential environment to navigate emotional challenges, stress, anxiety, and relationship issues with certified mental wellness experts.'
                ],
                'Career' => [
                    'tag' => 'VERIFIED CAREER GUIDANCE',
                    'sub' => 'Expert astrological career guidance, job promotion, business success, and financial growth solutions.',
                    'about' => 'Career Consultation offers in-depth analysis of your 10th house, planetary dashas, and vocational potential to guide your job changes, business ventures, and career growth.'
                ],
                'Relationship' => [
                    'tag' => 'VERIFIED RELATIONSHIP GUIDANCE',
                    'sub' => 'Love, marriage compatibility, relationship healing, and relationship problem solutions.',
                    'about' => 'Relationship consultation helps resolve misunderstandings, improve emotional bonding, and evaluate compatibility using proven astrological and counseling methods.'
                ],
                'Child Birth Healing' => [
                    'tag' => 'VERIFIED REIKI HEALING',
                    'sub' => 'Divine Reiki energy healing for fertility, safe pregnancy, and blessed childbirth.',
                    'about' => 'Child Birth Reiki Healing channels gentle, high-vibration universal life-force energy to support fertility, healthy conception, and a smooth pregnancy journey.'
                ],
                'Legal Matters Healing' => [
                    'tag' => 'VERIFIED HEALING SERVICE',
                    'sub' => 'Energy healing and spiritual remedies to resolve legal disputes, court cases, and conflict resolution.',
                    'about' => 'Legal Matters Healing combines spiritual energy clearing, protective mantras, and astrological remedies to reduce friction, promote justice, and resolve legal disputes favorably.'
                ],
            ];

            $serviceInfo = $detailsMap[$serviceName] ?? [
                'tag' => 'VERIFIED SPECIALIST SERVICE',
                'sub' => 'Specialized 1-on-1 consultation & energy guidance by verified experts.',
                'about' => 'This specialized consultation service connects you with certified experts and experienced practitioners for personalized guidance, clarity, and effective remedies tailored to your life situation.'
            ];

            // The description written in the admin panel comes first
            $written = \App\Models\ReikiService::where('isActive', 1)->where('title', $serviceName)->value('about_description');
            if (trim(strip_tags((string) $written)) !== '') {
                $serviceInfo['about'] = $written;
            }

            $astrologersQuery = DB::table('astrologers')
                ->where('isActive', 1)
                ->where('isVerified', 1)
                ->where('isDelete', 0);

            if ($serviceName) {
                $astrologersQuery->where(function ($q) use ($serviceName) {
                    $q->where('astrologer_type', 'LIKE', "%{$serviceName}%")
                      ->orWhereRaw("FIND_IN_SET(?, astrologer_type)", [$serviceName]);
                });
            }

            $astrologers = $astrologersQuery->take(10)->get();

            return view('frontend.pages.consultation-details', compact('serviceName', 'serviceInfo', 'astrologers'));
        } catch (\Exception $e) {
            return redirect()->route('front.consultationServices');
        }
    }

}
