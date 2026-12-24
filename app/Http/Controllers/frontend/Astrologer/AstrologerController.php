<?php

namespace App\Http\Controllers\frontend\Astrologer;

use App\Http\Controllers\Controller;
use App\Models\AstrologerCategory;
use App\Models\AdminModel\TravelCountry;
use App\Models\AdminModel\MainSourceOfBusiness;
use App\Models\AdminModel\HighestQualification;
use App\Models\UserModel\AstromallProduct;
use App\Models\AdminModel\DegreeOrDiploma;
use App\Models\AdminModel\FulltimeJob;
use App\Models\AstrologerDocument;
use App\Models\AdminModel\SystemFlag;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use App\Models\AstrologerModel\AstrologerAvailability;
use App\Models\UserModel\UserDeviceDetail;
use Illuminate\Support\Str;
use App\Models\AdminModel\User;
use App\Models\AstrologerModel\Astrologer;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpFoundation\Session\Session;
use App\Models\Country;
use App\Models\Puja;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use App\Models\UserModel\UserWallet;

class AstrologerController extends Controller
{
    public function AstrologerAccount()
    {
        if(!astroauthcheck())
        return redirect()->route('front.astrologerlogin');


        $session = new Session();
        $token = $session->get('astrotoken');

        $getAstrologer = Http::withoutVerifying()->post(url('/') . '/api/getAstrologerById', [
            'astrologerId' => astroauthcheck()['astrologerId'],'token' => $token
        ])->json();
        $user= DB::table('users')->where('id','=', $getAstrologer['recordList'][0]['userId'])->first();


        $categories = AstrologerCategory::all();
        $skills = Skill::all();
        $country = Country::all();

        $languages = DB::table('languages')->get();
        $mainSourceBusiness = MainSourceOfBusiness::query()->get();
        $highestQualification = HighestQualification::query()->get();
        $qualifications = DegreeOrDiploma::query()->get();
        $jobs = FulltimeJob::query()->get();
        $countryTravel = TravelCountry::query()->get();
        $getsystemflag = Http::withoutVerifying()->post(url('/') . '/api/getSystemFlag',[
            'token' => $token,
        ])->json();
        $documents = AstrologerDocument::query()->get();
        $getsystemflag = collect($getsystemflag['recordList']);
        $appname = $getsystemflag->where('name', 'AppName')->first();

        return view('frontend.astrologers.pages.profileupdate',compact('getAstrologer','documents','user','categories','skills','languages','mainSourceBusiness','highestQualification','qualifications','jobs','countryTravel','getsystemflag','appname','country'));
    }

    #---------------------------------------------------------------------------------------------------------------------------------------------------------------------------

    public function updateAstrologer(Request $request)
    {
        $authAstro = astroauthcheck();
        if (!$authAstro || empty($authAstro['id'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 401,
                    'message' => 'Unauthorized',
                ], 401);
            }
            return redirect()->route('front.astrologerlogin');
        }

        $authUserId = (int) $authAstro['id'];
        $ownedAstrologer = Astrologer::where('userId', $authUserId)
            ->where('isDelete', 0)
            ->first();

        if (
            ($request->filled('userId') && (int) $request->input('userId') !== $authUserId)
            || ($request->filled('id') && (!$ownedAstrologer || (int) $request->input('id') !== (int) $ownedAstrologer->id))
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 403,
                    'message' => 'Forbidden: you can only update your own profile.',
                ], 403);
            }
            abort(403, 'Forbidden: you can only update your own profile.');
        }

        if (!$ownedAstrologer) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Astrologer is not found',
                ], 404);
            }
            return redirect()->back()->with('error', 'Astrologer profile not found.');
        }

        $user = User::find($authUserId);
        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 401,
                    'message' => 'Unauthorized',
                ], 401);
            }
            return redirect()->route('front.astrologerlogin');
        }

        $existingNormalizedContact = \App\Support\PhoneNumberNormalizer::normalizeForLookup(
            (string) ($ownedAstrologer->contactNo ?? $user->contactNo ?? '')
        );

        $validator = Validator::make($request->all(), [
            'contactNo' => [
                'required',
                function ($attribute, $value, $fail) use ($authUserId, $existingNormalizedContact) {
                    $normalized = \App\Support\PhoneNumberNormalizer::normalizeIndianMobile((string) $value);
                    if ($normalized === null) {
                        $fail('Please enter a valid 10-digit mobile number starting with 6-9.');
                        return;
                    }
                    if ($normalized !== $existingNormalizedContact
                        && \App\Support\PhoneAccountLookup::astrologerContactExists($normalized, $authUserId)) {
                        $fail('The contact no has already been taken.');
                    }
                },
            ],
            'upi' => [
                'nullable',
                function ($attribute, $value, $fail) {
                    if ($value !== null && trim((string) $value) !== '' && !\App\Support\PhoneNumberNormalizer::isValidUpi((string) $value)) {
                        $fail('Please enter a valid UPI ID.');
                    }
                },
            ],
            'email' => 'required|email|unique:users,email,' . $user->id,
            'dailyContribution' => 'required',
            'languageKnown' => 'required',
            'primarySkill' => 'required',
            'allSkill' => 'required',
            'mainSourceOfBusiness' => 'nullable',
            'minimumEarning' => 'nullable',
            'maximumEarning' => 'nullable',
            'whyOnBoard' => 'nullable',
            'address' => 'nullable|string',
            'whatsappNo' => 'required',
            'aadharNo' => 'required',
            'pancardNo' => 'required',
            'ifscCode' => 'required',
            'bankBranch' => 'required',
            'bankName' => 'required',
            'accountNumber' => 'required',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $normalizedContact = \App\Support\PhoneNumberNormalizer::normalizeIndianMobile((string) $request->contactNo)
            ?? trim((string) $request->contactNo);
        $contactChanged = ($normalizedContact !== $existingNormalizedContact);

        try {

            if (request('profileImage')) {
                // Encode the new profile image
                $profileImage = base64_encode(file_get_contents($request->file('profileImage')));
            } else {
                // No new profile image provided
                $profileImage = null;
            }

            if ($profileImage) {

                if (Str::contains($profileImage, 'storage')) {
                    $path = $profileImage;
                } else {
                    $time = Carbon::now()->timestamp;
                    $destinationPath = 'public/storage/images/';
                    $imageName = 'astrologer_' . $request->id . '_' . $time;
                    $path = $destinationPath . $imageName . '.png';

                    $isFile = explode('.', $path);
                    if (!(file_exists($path) && count($isFile) > 1)) {
                        \App\Helpers\MediaStorage::put($path, base64_decode($profileImage));
                    }

                    if (request('oldProfileImage')) {
                        $oldImagePath = request('oldProfileImage');
                        // The path comes from the form: only delete it when it is this astrologer's current photo
                        $currentImage = DB::table('astrologers')->where('id', astroauthcheck()['astrologerId'] ?? 0)->value('profileImage');
                        if ($currentImage && $currentImage === $oldImagePath && \App\Helpers\MediaStorage::has($oldImagePath)) {
                            \App\Helpers\MediaStorage::delete($oldImagePath);
                        }
                    }
                }
            } else {
                $path = request('oldProfileImage');
            }



            $astrologer = \App\Support\ProfileUniquenessLock::withLock('astro_contact_' . $normalizedContact, function () use ($request, $user, $ownedAstrologer, $authUserId, $normalizedContact, $contactChanged, $path) {
                return DB::transaction(function () use ($request, $user, $ownedAstrologer, $authUserId, $normalizedContact, $contactChanged, $path) {
                    if ($contactChanged && \App\Support\PhoneAccountLookup::astrologerContactExists($normalizedContact, $authUserId)) {
                        throw new \RuntimeException('The contact no has already been taken.');
                    }

                    $user->name = $request->name;
                    $user->contactNo = $normalizedContact;
                    $user->email = $request->email;
                    $user->birthDate = $request->birthDate;
                    $user->profile = $path;
                    $user->gender = $request->gender;
                    $user->location = $request->currentCity;
                    $user->countryCode = $request->countryCode;
                    $user->update();

                    $slug = Str::slug($request->name, '-');
                    $originalSlug = $slug;
                    $counter = 1;
                    while (DB::table('astrologers')->where('slug', $slug)->where('id', '!=', $ownedAstrologer->id)->exists()) {
                        $slug = $originalSlug . '-' . $counter;
                        $counter++;
                    }

                    $astrologer = Astrologer::where('id', (int) $ownedAstrologer->id)
                        ->where('userId', $authUserId)
                        ->first();
                    if (!$astrologer) {
                        return null;
                    }

                    $astrologer->userId = $authUserId;
                    $astrologer->contactNo = $normalizedContact;
                    $astrologer->email = $request->email;
                $astrologer->primarySkill = implode(',', ($request->primarySkill));
                $astrologer->allSkill = implode(',', $request->allSkill);
                $astrologer->languageKnown = implode(',', $request->languageKnown);
                $astrologer->profileImage = $path;
                $astrologer->experienceInYears = $request->experienceInYears;
                $astrologer->name = $request->name;
                $astrologer->slug = $slug;
                $astrologer->dailyContribution = $request->dailyContribution;
                $astrologer->hearAboutAstroguru = $request->hearAboutAstroguru;
                $astrologer->isWorkingOnAnotherPlatform = $request->isWorkingOnAnotherPlatform;
                $astrologer->whyOnBoard = $request->whyOnBoard;
                $astrologer->currentCity = $request->currentCity;
                $astrologer->address = $request->address;
                $astrologer->mainSourceOfBusiness = $request->mainSourceOfBusiness;
                $astrologer->college = $request->college;
                $astrologer->learnAstrology = $request->learnAstrology;
                $astrologer->astrologerCategoryId = implode(',', $request->astrologerCategoryId);
                $astrologer->instaProfileLink = $request->instaProfileLink;
                $astrologer->linkedInProfileLink = $request->linkedInProfileLink;
                $astrologer->facebookProfileLink = $request->facebookProfileLink;
                $astrologer->websiteProfileLink = $request->websiteProfileLink;
                $astrologer->youtubeChannelLink = $request->youtubeChannelLink;
                $astrologer->isAnyBodyRefer = $request->isAnyBodyRefer;
                $astrologer->minimumEarning = $request->minimumEarning;
                $astrologer->maximumEarning = $request->maximumEarning;
                $astrologer->loginBio = $request->loginBio;
                $astrologer->NoofforeignCountriesTravel = $request->NoofforeignCountriesTravel;
                $astrologer->currentlyworkingfulltimejob = $request->currentlyworkingfulltimejob;
                $astrologer->goodQuality = $request->goodQuality;
                $astrologer->biggestChallenge = $request->biggestChallenge;
                $astrologer->whatwillDo = $request->whatwillDo;
                $astrologer->nameofplateform = $request->nameofplateform;
                $astrologer->monthlyEarning = $request->monthlyEarning;
                $astrologer->referedPerson = $request->referedPerson;
                $astrologer->charge = $request->charge;
                $astrologer->charge_usd = $request->charge_usd;
            $astrologer->videoCallRate_usd = $request->videoCallRate_usd;
            $astrologer->reportRate_usd = $request->reportRate_usd;
            $astrologer->videoCallRate = $request->videoCallRate;
            $astrologer->reportRate = $request->reportRate;

                // $astrologer->country = $request->country;
                 $astrologer->whatsappNo = $request->whatsappNo;
            $astrologer->aadharNo = $request->aadharNo;
            $astrologer->pancardNo = $request->pancardNo;
             $astrologer->ifscCode = $request->ifscCode;
            $astrologer->bankBranch = $request->bankBranch;
            $astrologer->bankName = $request->bankName;
            $astrologer->accountNumber = $request->accountNumber;
            $astrologer->accountType = $request->accountType;
            $astrologer->upi = $request->upi;
            $astrologer->accountHolderName = $request->accountHolderName;

                $documents = AstrologerDocument::all();
                foreach ($documents as $document) {
                    $inputName = Str::snake(preg_replace('/[^a-zA-Z0-9]+/', ' ', $document->name));

                    // Check if column exists, create if not
                    if (!Schema::hasColumn('astrologers', $inputName)) {
                        Schema::table('astrologers', function (Blueprint $table) use ($inputName) {
                            $table->string($inputName)->nullable();
                        });
                    }

                    $existingDoc = $astrologer->$inputName ?? ($inputName === 'aadhar_card_front_page' ? $astrologer->aadhar_card : null);

                    if ($request->hasFile($inputName)) {
                        $docImage = base64_encode(file_get_contents($request->file($inputName)));
                        $time = Carbon::now()->timestamp;
                        $destinationpath = 'public/storage/images/documents/';
                        $imageName = $inputName . '_' . $astrologer->id . $time;
                        $docPath = $destinationpath . $imageName . '.png';
                        \App\Helpers\MediaStorage::put($docPath, base64_decode($docImage));
                        $astrologer->$inputName = $docPath;
                        if ($inputName === 'aadhar_card_front_page') {
                            $astrologer->aadhar_card = $docPath;
                            $astrologer->aadhar_card_front = $docPath;
                        } elseif ($inputName === 'aadhar_card_back_page') {
                            $astrologer->aadhar_card_back = $docPath;
                        }
                    } elseif (!$request->hasFile($inputName) && $existingDoc) {
                        // Keep existing document if no new file uploaded
                        $astrologer->$inputName = $existingDoc;
                        if ($inputName === 'aadhar_card_front_page') {
                            $astrologer->aadhar_card = $existingDoc;
                            $astrologer->aadhar_card_front = $existingDoc;
                        } elseif ($inputName === 'aadhar_card_back_page') {
                            $astrologer->aadhar_card_back = $existingDoc;
                        }
                    } else {
                        $astrologer->$inputName = null;
                    }
                }

                $astrologer->update();
                if ($request->userDeviceDetails) {
                    \App\Services\DeviceTokenService::register($authUserId, $request->only([
                        'appId', 'deviceId', 'fcmToken', 'deviceLocation', 'deviceManufacturer', 'deviceModel', 'appVersion', 'subscription_id',
                    ]));
                }
                if ($request->astrologerAvailability) {
                    DB::Table('astrologer_availabilities')
                        ->where('astrologerId', '=', $astrologer->id)->delete();
                    foreach ($request->astrologerAvailability as $astrologeravailable) {
                        foreach ($astrologeravailable['time'] as $availability) {
                            AstrologerAvailability::create([
                                'astrologerId' => $astrologer->id,
                                'day' => $astrologeravailable['day'],
                                'fromTime' => $availability['fromTime'],
                                'toTime' => $availability['toTime'],
                                'createdBy' => $astrologer['id'],
                                'modifiedBy' => $astrologer['id'],
                            ]);
                        }
                    }
                }
                $astrologer->astrologerAvailability = $request->astrologerAvailability;

                return $astrologer;
                });
            });

            if ($astrologer) {
                $astrologer->allSkill = array_map('intval', explode(',', $astrologer->allSkill));
                $astrologer->primarySkill = array_map('intval', explode(',', $astrologer->primarySkill));
                $astrologer->languageKnown = array_map('intval', explode(',', $astrologer->languageKnown));
                $astrologer->astrologerCategoryId =
                    array_map('intval', explode(',', $astrologer->astrologerCategoryId));
                $allSkill = DB::table('skills')
                    ->whereIn('id', $astrologer->allSkill)
                    ->select('name', 'id')
                    ->get();
                $primarySkill = DB::table('skills')
                    ->whereIn('id', $astrologer->primarySkill)
                    ->select('name', 'id')
                    ->get();
                $languageKnown = DB::table('languages')
                    ->whereIn('id', $astrologer->languageKnown)
                    ->select('languageName', 'id')
                    ->get();
                $catgory = DB::table('astrologer_categories')
                    ->whereIn('id', $astrologer->astrologerCategoryId)
                    ->select('name', 'id')
                    ->get();
                $astrologer->allSkill = $allSkill;
                $astrologer->primarySkill = $primarySkill;
                $astrologer->languageKnown = $languageKnown;
                $astrologer->astrologerCategoryId = $catgory;
                return redirect()->back()->with('success', 'Your Profile Update Successfully !');
            }
            return redirect()->back()->with('error', 'Astrologer profile not found.');
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    #-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------


    public function getAstrologerWallet(Request $request)
    {
        Artisan::call('cache:clear');
        if (!astroauthcheck())
            return redirect()->route('front.astrologerindex');
        $session = new Session();
        $token = $session->get('astrotoken');
        $getAstrologer = Http::withoutVerifying()->post(url('/') . '/api/getAstrologerById', [
            'astrologerId' => astroauthcheck()['astrologerId'],
            'token' => $token,

        ])->json();
        $getProfile = Http::withoutVerifying()->post(url('/') . '/api/getProfile', [
            'token' => $token,
        ])->json();
        $withdrawlrequest = Http::withoutVerifying()->post(url('/') . '/api/withdrawlrequest/get', [
            'astrologerId' => astroauthcheck()['astrologerId'],
             'token' => $token,
        ])->json();

        // dd($withdrawlrequest);

        $withdrawMethod = DB::table('withdrawmethods')
        ->get();

        $getsystemflag = SystemFlag::all();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();
        return view('frontend.astrologers.pages.astrologer-wallet', [
            'getAstrologer' => $getAstrologer,
            'getProfile' => $getProfile,
            'currency' => $currency,
            'withdrawMethod' => $withdrawMethod,
            'withdrawlrequest' => $withdrawlrequest,
        ]);
    }
    #--------------------------------------------------------------------------------------------------------------------------------------------------------------
    public function AstrologerWalletRecharge(Request $request)
    {
        Artisan::call('cache:clear');
        if (!astroauthcheck())
            return redirect()->route('front.astrologerindex');
        $session = new Session();
        $token = $session->get('astrotoken');
        $getRechargeAmount = Http::withoutVerifying()->post(url('/') . '/api/getRechargeAmount',[
            'token' => $token,
        ])->json();
        $getsystemflag = SystemFlag::all();
        $gstvalue = $getsystemflag->where('name', 'Gst')->first();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();
        $getamount = collect($getRechargeAmount['recordList']);
        $selectedamount = $getamount->first();
        $getProfile = Http::withoutVerifying()->post(url('/') . '/api/getProfile', [
            'token' => $token,
        ])->json();
        return view('frontend.astrologers.pages.astrologer-wallet-recharge', [
            'getRechargeAmount' => $getRechargeAmount,
            'gstvalue' => $gstvalue,
            'currency' => $currency,
            'selectedamount' => $selectedamount,
            'getProfile' => $getProfile,
        ]);
    }
    #----------------------------------------------------------------------------------------------------------------------------------------------------------
    public function getAstrologerChat(Request $request)
    {
        Artisan::call('cache:clear');
        if (!astroauthcheck())
            return redirect()->route('front.astrologerindex');
        $session = new Session();
        $token = $session->get('astrotoken');
        $getAstrologerChat = Http::withoutVerifying()->post(url('/') . '/api/getAstrologerById', [
            'astrologerId' => astroauthcheck()['astrologerId'],
            'token' => $token,
        ])->json();
        // dd($getAstrologerChat);
        $getProfile = Http::withoutVerifying()->post(url('/') . '/api/getProfile', [
            'token' => $token,
        ])->json();

        $pujas = Puja::where('astrologerId', astroauthcheck()['astrologerId'])
        ->where('created_by', 'astrologer')
        ->select('id', 'puja_title', 'puja_place', 'puja_price', 'long_description', 'puja_start_datetime', 'puja_end_datetime','puja_images')
        ->get();
        $astrologerId = astroauthcheck()['astrologerId'];

$currentDatetime = \Carbon\Carbon::now();
$pujas = Puja::where(function ($query) use ($astrologerId) {
        $query->where(function ($q) use ($astrologerId) {
            $q->where('astrologerId', $astrologerId)
              ->where('puja_status', 1);
        })
        ->orWhere(function ($q) {
            $q->where('created_by', 'admin')
              ->where('puja_status', 1);
        });
    })
    ->select(
        'id',
        'puja_title',
        'puja_place',
        'puja_price',
        'long_description',
        'puja_start_datetime',
        'puja_end_datetime',
        'puja_images'
    )
    ->get();

        $getsystemflag = SystemFlag::all();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();
        return view('frontend.astrologers.pages.astrologer-chats', [
            'getAstrologerChat' => $getAstrologerChat,
            'getProfile' => $getProfile,
            'currency' => $currency,
            'pujas'=>$pujas
        ]);
    }
    #----------------------------------------------------------------------------------------------------------------------------------------------------------
    public function getAstrologerCall(Request $request)
    {
        Artisan::call('cache:clear');
        if (!astroauthcheck())
            return redirect()->route('front.astrologerindex');
        $session = new Session();
        $token = $session->get('astrotoken');
        $getAstrologerCall = Http::withoutVerifying()->post(url('/') . '/api/getAstrologerById', [
            'astrologerId' => astroauthcheck()['astrologerId'],
            'token' => $token,
        ])->json();
        $getProfile = Http::withoutVerifying()->post(url('/') . '/api/getProfile', [
            'token' => $token,
        ])->json();
        $pujas = Puja::where('astrologerId', astroauthcheck()['astrologerId'])
        ->where('created_by', 'astrologer')
        ->select('id', 'puja_title', 'puja_place', 'puja_price', 'long_description', 'puja_start_datetime', 'puja_end_datetime','puja_images')
        ->get();
        $getsystemflag = SystemFlag::all();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();
        return view('frontend.astrologers.pages.astrologer-calls', [
            'getAstrologerCall' => $getAstrologerCall,
            'getProfile' => $getProfile,
            'currency' => $currency,
            'pujas'=>$pujas
        ]);
    }
    #----------------------------------------------------------------------------------------------------------------------------------------------------------
    public function getAstrologerReport(Request $request)
    {
        Artisan::call('cache:clear');
        if (!astroauthcheck())
            return redirect()->route('front.astrologerindex');
        $session = new Session();
        $token = $session->get('astrotoken');
        $getAstrologerReport = Http::withoutVerifying()->post(url('/') . '/api/getAstrologerById', [
            'astrologerId' => astroauthcheck()['astrologerId'],
            'token' => $token,
        ])->json();
        $getProfile = Http::withoutVerifying()->post(url('/') . '/api/getProfile', [
            'token' => $token,
        ])->json();
        $getsystemflag = SystemFlag::all();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();
        return view('frontend.astrologers.pages.astrologer-reports', [
            'getAstrologerReport' => $getAstrologerReport,
            'getProfile' => $getProfile,
            'currency' => $currency,
        ]);
    }
    #--------------------------------------------------------------------------------------------------------------------------------------------------------------------------
    public function LiveAstrologers(Request $request)
    {
        Artisan::call('cache:clear');
        $liveAstrologer = DB::table('liveastro')
            ->join('astrologers', 'astrologers.id', '=', 'liveastro.astrologerId')
            ->where('liveastro.isActive', '=', true)
            ->select('astrologers.name', 'astrologers.profileImage', 'liveastro.*', 'astrologers.charge', 'astrologers.videoCallRate')
            ->orderBy('id', 'DESC')
            ->where('liveastro.astrologerId', astroauthcheck()['astrologerId'])
            ->first();
        if (!$liveAstrologer)
            return redirect()->route('front.astrologerindex');
        $wallet_amount = '';
        if (astroauthcheck())
         $userWalletAmount = UserWallet::where('userId', astroauthcheck())->value('amount') ?? 0;
            $wallet_amount = $userWalletAmount;
        $getGift = Http::withoutVerifying()->post(url('/') . '/api/getGift')->json();
        $agoraAppIdValue = DB::table('systemflag')
        ->where('name', 'AgoraAppId')
        ->select('value')
        ->first();
        $agorcertificateValue = DB::table('systemflag')
        ->where('name', 'AgoraAppCertificate')
        ->select('value')
        ->first();
        $RtmToken = Http::withoutVerifying()->post(url('/') . '/api/generateToken', [
            'appID' => $agoraAppIdValue->value,
            'appCertificate' => $agorcertificateValue->value,
            'user' => 'liveAstrologer_' . astroauthcheck()['id'],
            'channelName' =>$liveAstrologer->channelName
        ])->json();
        $getsystemflag = SystemFlag::all();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();

        $astromallProduct = AstromallProduct::query();
        $astromallProduct->where('isActive', '=', true);
        $astromallProduct->where('isDelete', '=', false);
        if ($s = $request->input(key:'s')) {
            $astromallProduct->where('name', 'like', '%' . $s . '%');
        }
        $astromallProduct= $astromallProduct->get();


        $getsystemflag = DB::table('systemflag')
        ->get();

        return view('frontend.astrologers.pages.live-astrologer', [
            'liveAstrologer' => $liveAstrologer,
            'wallet_amount' => $wallet_amount,
            'getGift' => $getGift,
            'agoraAppIdValue' => $agoraAppIdValue->value,
            'currency'=>$currency,
            'RtmToken'=>$RtmToken,
            'astromallProduct'=>$astromallProduct
        ]);
    }

    public function deleteAstrologerAccount(Request $request, \App\Services\AccountDeletionService $deletionService)
    {
        $authAstro = astroauthcheck();
        if (!$authAstro || empty($authAstro['id']) || empty($authAstro['astrologerId'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 401,
                    'message' => 'Unauthorized',
                ], 401);
            }
            return redirect()->route('front.astrologerlogin');
        }

        $session = new Session();
        $token = $session->get('astrotoken');
        $result = $deletionService->deleteAstrologer(
            (int) $authAstro['astrologerId'],
            (int) $authAstro['id'],
            $token,
            true
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $result['status'],
                'message' => $result['message'],
            ], $result['status']);
        }

        if (empty($result['success'])) {
            return redirect()->route('front.profileupdate')->with('error', $result['message']);
        }

        return redirect()->route('front.astrologerlogin')->with('success', $result['message']);
    }
}
