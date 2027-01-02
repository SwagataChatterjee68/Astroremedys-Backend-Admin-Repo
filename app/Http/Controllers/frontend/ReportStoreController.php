<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\AppHomeSection;
use App\Models\Course;
use App\Models\UserModel\Payment;
use App\Services\ReportCatalog;
use App\Services\ReportOrderService;
use App\Services\WalletBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** PDF reports on the website: list, report page, birth details, payment, confirmation. */
class ReportStoreController extends Controller
{
    public function __construct(private ReportCatalog $catalog, private ReportOrderService $orders)
    {
    }

    public function index()
    {
        // Courses follow the "Astrology Courses" switch in Admin > App Home Sections
        $showCourses = AppHomeSection::where('app_route', 'course_list')->where('is_active', 1)->exists();

        $user = authcheck();

        return view('frontend.pages.reports.index', [
            'mine' => $user ? $this->orders->mine((int) $user['id']) : [],
            'reports' => $this->catalog->all(),
            'courses' => $showCourses ? Course::where('isActive', 1)->get() : collect(),
        ]);
    }

    public function show(string $key)
    {
        if (!$report = $this->catalog->find($key)) {
            return redirect()->route('front.astroEducation');
        }
        $others = $this->catalog->all()->where('key', '!=', $key)->where('language', $report['language']);
        $related = $others->sortBy(fn ($r) => [$r['category'] !== $report['category'], $r['type'] !== $report['type']])->take(4);
        [$inside, $about] = ReportCatalog::inside($report['description']);
        $user = authcheck();

        return view('frontend.pages.reports.show', [
            'report' => $report, 'related' => $related, 'inside' => $inside, 'about' => $about,
            'loggedIn' => (bool) $user,
            'mine' => $user ? ($this->orders->mine((int) $user['id'])[$key] ?? null) : null,
        ]);
    }

    public function details(string $key)
    {
        [$report, $user, $stop] = $this->start($key);
        if ($stop) {
            return $stop;
        }
        if (!$report['personal']) {
            return redirect()->route('front.reportPayment', $key);
        }

        return view('frontend.pages.reports.details', [
            'report' => $report,
            'saved' => session('report_details', []) + ['name' => $user['name'], 'email' => $user['email'], 'whatsapp' => $user['contactNo']],
        ]);
    }

    public function saveDetails(Request $request, string $key)
    {
        [$report, , $stop] = $this->start($key);
        if ($stop) {
            return $stop;
        }
        $partner = $report['needsPartner'] ? 'required' : 'nullable';
        // Not $request->validate(): with APP_DEBUG off the exception handler turns that into the error page
        $check = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'gender' => 'required|in:Male,Female,Other',
            'birthDate' => 'required|date_format:Y-m-d|before_or_equal:today|after:1900-01-01',
            'birthTime' => 'nullable|required_without:noTime|date_format:H:i',
            'noTime' => 'nullable|boolean',
            'birthPlace' => 'required|string|max:150',
            'email' => 'required|email|max:150',
            'whatsapp' => ['required', 'regex:/^\+?[0-9]{10,15}$/'],
            'partnerName' => $partner . '|string|max:100',
            'partnerBirthDate' => $partner . '|date_format:Y-m-d|before_or_equal:today|after:1900-01-01',
            'partnerBirthTime' => 'nullable|date_format:H:i',
            'partnerBirthPlace' => $partner . '|string|max:150',
        ], [
            'birthTime.required_without' => 'Enter your birth time, or tick "I don\'t know my birth time".',
            'whatsapp.regex' => 'Enter a valid WhatsApp number.',
        ], [
            'birthDate' => 'date of birth', 'birthPlace' => 'place of birth', 'whatsapp' => 'WhatsApp number',
            'partnerName' => "partner's name", 'partnerBirthDate' => "partner's date of birth", 'partnerBirthPlace' => "partner's place of birth",
        ]);
        if ($check->fails()) {
            return redirect()->route('front.reportDetails', $key)->withErrors($check)->withInput();
        }
        $data = $check->validated();
        if (!empty($data['noTime'])) {
            $data['birthTime'] = null;
        }
        session(['report_details' => array_filter($data, fn ($v) => $v !== null)]);

        return redirect()->route('front.reportPayment', $key);
    }

    public function payment(string $key)
    {
        [$report, $user, $stop] = $this->start($key, true);
        if ($stop) {
            return $stop;
        }

        return view('frontend.pages.reports.payment', [
            'report' => $report,
            'wallet' => (float) (DB::table('user_wallets')->where('userId', $user['id'])->value('amount') ?? 0),
        ]);
    }

    public function pay(Request $request, string $key)
    {
        [$report, $user, $stop] = $this->start($key, true);
        if ($stop) {
            return $stop;
        }
        $userId = (int) $user['id'];
        $method = $request->input('method');
        if (!in_array($method, ['upi', 'card', 'netbanking', 'wallet'], true)) {
            return redirect()->route('front.reportPayment', $key)->with('report_error', 'Please choose how you want to pay.');
        }
        $details = $report['personal'] ? session('report_details') : [];

        // A double click must not order twice
        if (!Cache::add('report_pay_' . $userId, 1, 10)) {
            return redirect()->route('front.reportPayment', $key)->with('report_error', 'Your last request is still being processed. Please wait a few seconds.');
        }

        if ($method === 'wallet' || $report['price'] <= 0) {
            $ref = $this->orders->payFromWallet($report, $userId, $details);
            if (!$ref) {
                Cache::forget('report_pay_' . $userId);

                return redirect()->route('front.reportPayment', $key)->with('report_error', 'Your wallet balance is too low. Please choose another way to pay.');
            }
            session()->forget('report_details');

            return redirect()->route('front.reportOrder', $ref);
        }

        $payment = Payment::create([
            'amount' => $report['price'],
            'cashback_amount' => 0,
            'inr_usd_conversion_rate' => DB::table('systemflag')->where('name', 'UsdtoInr')->value('value'),
            'userId' => $userId,
            'paymentStatus' => 'pending',
            'createdBy' => $userId,
            'modifiedBy' => $userId,
            // The payment table has no type of its own for reports; report_key marks it
            'payment_for' => 'wallet',
            'payment_order_info' => ['report_key' => $report['key'], 'title' => $report['title'], 'details' => $details],
        ]);
        Cache::forget('report_pay_' . $userId);

        return redirect(url('payment') . '?payid=' . $payment->id . '&method=' . $method);
    }

    public function order(string $ref)
    {
        $user = authcheck();
        $order = $user ? $this->orders->order($ref, (int) $user['id']) : null;

        return $order ? view('frontend.pages.reports.order', compact('order')) : redirect()->route('front.astroEducation');
    }

    /** @return array{0: ?array, 1: mixed, 2: mixed} report, customer, and a redirect when the step cannot be shown */
    private function start(string $key, bool $needsDetails = false): array
    {
        $report = $this->catalog->find($key);
        if (!$report) {
            return [null, null, redirect()->route('front.astroEducation')];
        }
        $user = authcheck();
        if (!$user) {
            return [$report, null, redirect()->route('front.report', ['key' => $key, 'login' => 1])];
        }
        // A ready-made PDF is bought once; a personal report can be ordered again when the last one is ready
        $mine = $this->orders->mine((int) $user['id'])[$key] ?? null;
        if ($mine && (!$report['personal'] || $mine['state'] === 'requested')) {
            return [$report, $user, redirect()->route('front.report', $key)];
        }
        $details = session('report_details', []);
        $missing = $report['personal'] && (empty($details['birthDate']) || ($report['needsPartner'] && empty($details['partnerName'])));
        if ($needsDetails && $missing) {
            return [$report, $user, redirect()->route('front.reportDetails', $key)];
        }

        return [$report, $user, null];
    }
}
