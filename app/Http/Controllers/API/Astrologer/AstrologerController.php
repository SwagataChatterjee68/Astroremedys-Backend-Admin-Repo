<?php

namespace App\Http\Controllers\API\Astrologer;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\DefaultProfile;
use App\Models\AdminModel\DegreeOrDiploma;
use App\Models\AdminModel\FulltimeJob;
use App\Models\AdminModel\HighestQualification;
use App\Models\AdminModel\Language;
use App\Models\AdminModel\MainSourceOfBusiness;
use App\Models\AdminModel\TravelCountry;
use App\Models\AiAstrologerModel\AiChatHistory;
use App\Models\AstrologerModel\Astrologer;
use App\Models\AstrologerModel\AstrologerAvailability;
use App\Models\AstrologerModel\AstrologerCategory;
use App\Models\AstrologerModel\AstrologerGift;
use App\Models\AstrologerModel\Skill;
use App\Models\CourseOrder;
use App\Models\UserModel\CallRequestApoinment;
use App\Models\UserModel\User;
use App\Models\User as BaseUser;
use App\Models\UserModel\UserDeviceDetail;
use App\Models\UserModel\UserRole;
use App\Models\UserModel\UserWallet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Request as Req;
use App\Models\PujaOrder;
use App\Models\UserModel\CallRequest;
use App\Models\UserModel\ChatRequest;
use App\Models\UserModel\UserOrder;
use App\Models\UserModel\UserReport;
use App\Models\AstrologerDocument;
use App\Models\WalletTransaction;
use Exception;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Mail;
use App\Models\EmailTemplate;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use App\Helpers\StorageHelper;


class AstrologerController extends Controller
{
    private const DOCUMENT_FIELDS = [
        'aadhar_card', 'aadhar_card_front', 'aadhar_card_front_page', 'aadhar_card_back', 'aadhar_card_back_page',
        'pan_card', 'certificate', 'certificate_test',
    ];

    private function documentColumnName(string $name): string
    {
        return Str::snake(preg_replace('/[^a-zA-Z0-9]+/', ' ', $name));
    }

    private function documentInput(array $documentMap, string $columnName)
    {
        if (array_key_exists($columnName, $documentMap)) {
            return $documentMap[$columnName];
        }

        $aliases = [
            'aadhar_card_front_page' => ['aadhar_card', 'aadhar_card_front', 'aadharCardFront', 'aadharCardFrontPage', 'aadhaar_card_front'],
            'aadhar_card_back_page' => ['aadhar_card_back', 'aadharCardBack', 'aadhar_card_back_page', 'aadharCardBackPage', 'aadhaar_card_back'],
            'certificate_test' => ['certificate', 'certificateTest'],
        ];

        foreach ($aliases[$columnName] ?? [] as $alias) {
            if (array_key_exists($alias, $documentMap)) {
                return $documentMap[$alias];
            }
        }

        return null;
    }

    private function documentUrl(?string $path): ?string
    {
        return \App\Helpers\StorageHelper::resolveMediaUrl($path);
    }

    /** Identity documents go only to the astrologer they belong to; everyone else gets null. */
    private function applyDocumentAccess($astrologer, Request $req): void
    {
        $isOwner = $astrologer->userId && (int) $astrologer->userId === $this->tokenUserId($req);
        $documentMap = $isOwner ? $this->buildDocumentMap($astrologer) : null;

        foreach (self::DOCUMENT_FIELDS as $field) {
            $astrologer->$field = $isOwner ? $this->documentUrl($astrologer->$field ?? null) : null;
        }
        if ($isOwner) {
            $astrologer->documentMap = $documentMap;
        }
    }

    private function tokenUserId(Request $req): ?int
    {
        try {
            $token = $req->bearerToken() ?: $req->input('token');
            if (!is_string($token) || $token === '' || !\Tymon\JWTAuth\Facades\JWTAuth::setToken($token)->check()) {
                return null;
            }

            return (int) \Tymon\JWTAuth\Facades\JWTAuth::setToken($token)->getPayload()->get('sub') ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Decoded image, or null when the app sent back the link of the document that is already saved. */
    private function documentBinary($value): ?string
    {
        if (!is_string($value) || trim($value) === '' || preg_match('#^\s*(https?://|/?(public/)?storage/)#i', $value)) {
            return null;
        }

        if (Str::startsWith($value, 'data:')) {
            $separator = strpos($value, ',');
            if ($separator === false) {
                throw new \InvalidArgumentException('Invalid document data URI.');
            }
            $value = substr($value, $separator + 1);
        }

        $value = rawurldecode(trim($value));
        $value = preg_replace('/\s+/', '', $value);
        $value = strtr($value, '-_', '+/');
        $padding = strlen($value) % 4;
        if ($padding > 0) {
            $value .= str_repeat('=', 4 - $padding);
        }

        $binary = base64_decode($value, true);
        if ($binary === false) {
            throw new \InvalidArgumentException('Invalid Base64 document image.');
        }

        return $binary;
    }

    private function buildDocumentMap($astrologer): array
    {
        $documentMap = [];

        foreach (AstrologerDocument::query()->get() as $document) {
            $columnName = $this->documentColumnName($document->name);
            if (!Schema::hasColumn('astrologers', $columnName)) {
                continue;
            }

            $value = $astrologer->$columnName ?? null;
            if (empty($value) && $columnName === 'aadhar_card_front_page') {
                $value = $astrologer->aadhar_card_front ?? $astrologer->aadhar_card ?? null;
            } elseif (empty($value) && $columnName === 'aadhar_card_back_page') {
                $value = $astrologer->aadhar_card_back ?? null;
            }

            $documentMap[$columnName] = $this->documentUrl($value);
        }

        return $documentMap;
    }

    //Add Astrologer
    public function addAstrologer(Request $req)
    {
        // Phase 2A: phone ownership proof via otp_token (purpose astrologer_register). Log-only until 2C.
        $tokenValid = $req->filled('otp_token')
            && \App\Services\OtpService::consumeToken($req->otp_token, $req->contactNo, 'astrologer_register');
        if (!$tokenValid) {
            if (config('otp.signup_require_otp_token', false)) {
                return $this->signupError(400, 'OTP_REQUIRED', 'Please verify your mobile number with the OTP first.');
            }
            Log::warning('Astrologer registration without valid otp_token (Phase 2A, allowed)', [
                'token_supplied' => $req->filled('otp_token'),
            ]);
        }

        // Selected services are checked before anything is saved, so a bad selection gets a clear message
        // instead of a database error half-way through registration.
        if ($req->has('services_json')) {
            if ($serviceError = $this->validateSignupServices($req->services_json)) {
                return $serviceError;
            }
        }

        try {
            DB::beginTransaction();

            // Map alternative field names to database columns
            if ($req->has('display_name')) $req->merge(['displayName' => $req->input('display_name')]);
            if ($req->has('callCharge')) $req->merge(['charge' => $req->input('callCharge')]);
            if ($req->has('call_charge')) $req->merge(['charge' => $req->input('call_charge')]);
            if ($req->has('videoCallCharge')) $req->merge(['videoCallRate' => $req->input('videoCallCharge')]);
            if ($req->has('video_call_charge')) $req->merge(['videoCallRate' => $req->input('video_call_charge')]);
            if ($req->has('chatCharge')) $req->merge(['reportRate' => $req->input('chatCharge')]);
            if ($req->has('chat_charge')) $req->merge(['reportRate' => $req->input('chat_charge')]);
            if ($req->has('specialization') && !$req->has('astrologerCategoryId')) $req->merge(['astrologerCategoryId' => $req->input('specialization')]);

            $data = $req->only(
                'name',
                'displayName',
                'email',
                'contactNo',
                'gender',
                'birthDate',
                'primarySkill',
                'allSkill',
                'languageKnown',
                'profileImage',
                'charge',
                'experienceInYears',
                'dailyContribution',
                'isWorkingOnAnotherPlatform',
                'whyOnBoard',
                'interviewSuitableTime',
                'mainSourceOfBusiness',
                'highestQualification',
                'degree',
                'college',
                'learnAstrology',
                'astrologerCategoryId',
                'instaProfileLink',
                'facebookProfileLink',
                'linkedInProfileLink',
                'youtubeChannelLink',
                'websiteProfileLink',
                'isAnyBodyRefer',
                'minimumEarning',
                'maximumEarning',
                'loginBio',
                'NoofforeignCountriesTravel',
                'currentlyworkingfulltimejob',
                'goodQuality',
                'biggestChallenge',
                'whatwillDo',
                'isVerified',
                'whatsappNo',
                'pancardNo',
                'aadharNo',
                'ifscCode',
                'bankBranch',
                'bankName',
                'accountType',
                'accountNumber',
                'upi',
                'address',
                'videoCallRate',
                'reportRate',
                'astrologer_type',
            );


            //Validate the data
            $validator = Validator::make($data, [
                'astrologerCategoryId' => 'required',
                'name' => 'required|string',
                'displayName' => 'nullable|string',
                'email' => 'required|unique:users,email,NULL,id,deleted_at,NULL',
                'contactNo' => [
                    'required',
                    'max:10',
                    function ($attribute, $value, $fail) {
                        if (\App\Support\PhoneAccountLookup::astrologerContactExists((string) $value)) {
                            $fail('This mobile number is already registered. Please log in instead.');
                        }
                    },
                ],
                'gender' => 'required',
                'birthDate' => 'required',
                'dailyContribution' => 'required',
                'languageKnown' => 'required',
                'primarySkill' => 'nullable',
                'allSkill' => 'nullable',
                'charge' => 'nullable',
                'experienceInYears' => 'nullable',
                'interviewSuitableTime' => 'nullable',
                'mainSourceOfBusiness' => 'nullable',
                'minimumEarning' => 'nullable',
                'maximumEarning' => 'nullable',
                'whyOnBoard' => 'nullable',
                'highestQualification' => 'nullable',
                'whatsappNo' => 'required',
                'aadharNo' => 'required',
                'pancardNo' => 'required',
                'ifscCode' => 'required',
                'bankBranch' => 'required',
                'bankName' => 'required',
                'accountNumber' => 'required',
                'videoCallRate' => 'nullable',
                'reportRate' => 'nullable',
                'address' => 'nullable|string',
                'astrologer_type' => 'required|array',
                // 'country'=>'required',
            ], self::SIGNUP_VALIDATION_MESSAGES, self::SIGNUP_FIELD_LABELS);
            if ($validator->fails()) {
                DB::rollback();
                
                $formattedErrors = [];
                foreach ($validator->messages()->toArray() as $key => $messages) {
                    $formattedErrors[$key] = $messages[0];
                }

                // Same 'error' map as before (existing apps read it) plus a plain 'message', an 'error_code' and 'errors'.
                return $this->signupError(400, $this->signupValidationCode($validator), reset($formattedErrors) ?: 'Please check the highlighted fields.', $formattedErrors, ['error' => $formattedErrors]);
            }

            $countryCode = !empty($req->countryCode) ? $req->countryCode : '+91';

            $user = User::create([
                'name' => $req->name,
                'contactNo' => $req->contactNo,
                'email' => $req->email,
                'birthDate' => $req->birthDate,
                'gender' => $req->gender,
                'location' => $req->currentCity,
                'countryCode' => $countryCode,
                'country' => $countryCode == '+91' ? 'india' : $req->country,
            ]);
            $referral_token = "REF" . numberToCharacterString($user->id);
            $user->update([
                'referral_token' => $referral_token,
            ]);

            $slug = Str::slug($req->name, '-');
            $originalSlug = $slug;
            $counter = 1;
            while (DB::table('astrologers')->where('slug', $slug)->exists()) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }

            //Create a new astrologer
            $astrologer = Astrologer::create([
                'name' => $req->name,
                'displayName' => !empty($req->displayName) ? $req->displayName : $req->name,
                'slug' => $slug,
                'userId' => $user->id,
                'email' => $req->email,
                'contactNo' => $req->contactNo,
                'gender' => $req->gender,
                'birthDate' => $req->birthDate,
                'primarySkill' => $req->primarySkill ? implode(',', array_column($req->primarySkill, 'id')) : null,
                'allSkill' => $req->allSkill ? implode(',', array_column($req->allSkill, 'id')) : null,
                'languageKnown' => implode(',', array_column($req->languageKnown, 'id')),
                'charge' => $req->charge,
                'experienceInYears' => $req->experienceInYears,
                'dailyContribution' => $req->dailyContribution,
                'hearAboutAstroguru' => $req->hearAboutAstroguru,
                'isWorkingOnAnotherPlatform' => $req->isWorkingOnAnotherPlatform,
                'whyOnBoard' => $req->whyOnBoard,
                'interviewSuitableTime' => $req->interviewSuitableTime,
                'currentCity' => $req->currentCity,
                'address' => $req->address,
                'mainSourceOfBusiness' => $req->mainSourceOfBusiness,
                'highestQualification' => $req->highestQualification,
                'degree' => $req->degree,
                'college' => $req->college,
                'learnAstrology' => $req->learnAstrology,
                'astrologerCategoryId' => implode(',', array_column($req->astrologerCategoryId, 'id')),
                'instaProfileLink' => $req->instaProfileLink,
                'linkedInProfileLink' => $req->linkedInProfileLink,
                'facebookProfileLink' => $req->facebookProfileLink,
                'websiteProfileLink' => $req->websiteProfileLink,
                'youtubeChannelLink' => $req->youtubeChannelLink,
                'isAnyBodyRefer' => $req->isAnyBodyRefer,
                'minimumEarning' => $req->minimumEarning,
                'maximumEarning' => $req->maximumEarning,
                'loginBio' => $req->loginBio,
                'NoofforeignCountriesTravel' => $req->NoofforeignCountriesTravel,
                'currentlyworkingfulltimejob' => $req->currentlyworkingfulltimejob,
                'goodQuality' => $req->goodQuality,
                'biggestChallenge' => $req->biggestChallenge,
                'whatwillDo' => $req->whatwillDo,
                'isVerified' => false,
                'countryCode' => $countryCode,
                'country' => $countryCode == '+91' ? 'india' : $req->country,
                'videoCallRate' => $req->videoCallRate,
                'reportRate' => $req->reportRate ? $req->reportRate : 0,
                'nameofplateform' => $req->nameofplateform,
                'monthlyEarning' => $req->monthlyEarning,
                'referedPerson' => $req->referedPerson,

                'charge_usd' => $req->charge_usd,
                'videoCallRate_usd' => $req->videoCallRate_usd,
                'reportRate_usd' => $req->reportRate_usd,

                'whatsappNo' => $req->whatsappNo,
                'aadharNo' => $req->aadharNo,
                'pancardNo' => $req->pancardNo,
                'ifscCode' => $req->ifscCode,
                'bankBranch' => $req->bankBranch,
                'accountType' => $req->accountType,
                'bankName' => $req->bankName,
                'accountNumber' => $req->accountNumber,
                'upi' => $req->upi,
                'accountHolderName' => $req->accountHolderName,
                'astrologer_type' => implode(',', array_column($req->astrologer_type, 'id')),
            ]);
            $documents = AstrologerDocument::query()->get();
            $documentMap = $req->documentMap ?? [];
            if (is_string($documentMap)) {
                $documentMap = json_decode($documentMap, true) ?? [];
            }
            if (!is_array($documentMap)) {
                $documentMap = [];
            }

            foreach ($documents as $document) {
                $columnName = Str::snake(preg_replace('/[^a-zA-Z0-9]+/', ' ', $document->name));

                $docImage = $this->documentInput($documentMap, $columnName);
                $docIsBinary = false;
                if ($docImage === null) {
                    foreach ([$columnName, ...($columnName === 'aadhar_card_front_page' ? ['aadhar_card', 'aadhar_card_front', 'aadharCardFront', 'aadharCardFrontPage', 'aadhaar_card_front'] : []), ...($columnName === 'aadhar_card_back_page' ? ['aadhar_card_back', 'aadharCardBack', 'aadhar_card_back_page', 'aadharCardBackPage', 'aadhaar_card_back'] : []), ...($columnName === 'certificate_test' ? ['certificate', 'certificateTest'] : [])] as $fileKey) {
                        if ($req->hasFile($fileKey)) {
                            $docImage = file_get_contents($req->file($fileKey)->getRealPath());
                            $docIsBinary = true;
                            break;
                        }
                    }
                }

                // Check if the document exists in the input
                if ($docImage !== null) {
                    // Ensure the column exists in the astrologers table
                    if (!Schema::hasColumn('astrologers', $columnName)) {
                        Schema::table('astrologers', function (Blueprint $table) use ($columnName) {
                            $table->string($columnName)->nullable();
                        });
                    }

                    // Handle base64 document data
                    if ($docImage) {
                        $time = Carbon::now()->timestamp;
                        $destinationpath = 'storage/uploads/documents/';
                        $destinationDirectory = public_path($destinationpath);
                        if (!is_dir($destinationDirectory)) {
                            mkdir($destinationDirectory, 0777, true);
                        }
                        $imageName = $columnName . '_' . $req->id . '_' . $time;
                        $docPath = $destinationpath . $imageName . '.png';

                        $binary = $docIsBinary ? $docImage : $this->documentBinary($docImage);
                        if ($binary === null) {
                            continue;
                        }
                        if (!file_exists(public_path($docPath))) {
                            \App\Helpers\MediaStorage::put(public_path($docPath), $binary);
                        }

                        $astrologer->$columnName = $docPath;
                        if ($columnName === 'aadhar_card_front_page') {
                            $astrologer->aadhar_card = $docPath;
                            $astrologer->aadhar_card_front = $docPath;
                        } elseif ($columnName === 'aadhar_card_back_page') {
                            $astrologer->aadhar_card_back = $docPath;
                        }
                    }
                }
            }
            if ($req->profileImage) {
                $time = Carbon::now()->timestamp;
                $destinationpath = 'storage/uploads/';
                if (!file_exists($destinationpath)) {
                    mkdir($destinationpath, 0777, true);
                }
                $imageName = 'astrologer_' . $user->id . $time;
                $path = $destinationpath . $imageName . '.png';
                \App\Helpers\MediaStorage::put($path, base64_decode($req->profileImage));
            } else {
                $path = null;
            }
            $user->profile = $path;
            $user->update();
            $astrologer->profileImage = $path;
            $astrologer->update();

            // Optional "other images" gallery at signup: other_images[] (files) and/or other_images_base64[]
            if (\App\Services\AstrologerOtherImages::hasInput($req)) {
                [$otherItems, $otherError] = \App\Services\AstrologerOtherImages::collect($req, (int) $astrologer->id, 0);
                if ($otherError) {
                    DB::rollBack();
                    return $this->signupError(400, 'IMAGE_INVALID', $otherError);
                }
                DB::table('astrologers')->where('id', $astrologer->id)->update(['other_images' => json_encode($otherItems)]);
            }

            UserRole::create([
                'userId' => $user->id,
                'roleId' => 2,
            ]);
            if ($req->userDeviceDetails) {
                UserDeviceDetail::create([
                    'userId' => $user->id,
                    'appId' => $req->appId,
                    'deviceId' => $req->deviceId,
                    'fcmToken' => $req->fcmToken,
                    'deviceLocation' => $req->deviceLocation,
                    'deviceManufacturer' => $req->deviceManufacturer,
                    'deviceModel' => $req->deviceModel,
                    'appVersion' => $req->appVersion,
                    'subscription_id' => $req->subscription_id,
                ]);
            }
            $availabilityInput = $req->astrologerAvailability ?? $req->availability ?? $req->weeklySchedule;
            if ($availabilityInput) {
                $savedSchedule = AstrologerAvailability::syncSchedule($astrologer->id, $availabilityInput, $user->id);
                $astrologer->astrologerAvailability = $savedSchedule;
            } elseif ($req->boolean('apply_default_schedule') || $req->boolean('apply_default')) {
                $savedSchedule = AstrologerAvailability::syncSchedule($astrologer->id, null, $user->id, true);
                $astrologer->astrologerAvailability = $savedSchedule;
            } else {
                $astrologer->astrologerAvailability = AstrologerAvailability::getWeekSchedule($astrologer->id);
            }
            $astrologer->allSkill = $astrologer->allSkill ? array_map('intval', explode(',', $astrologer->allSkill)) : [];
            $astrologer->primarySkill = $astrologer->primarySkill ? array_map('intval', explode(',', $astrologer->primarySkill)) : [];
            $astrologer->languageKnown = array_map('intval', explode(',', $astrologer->languageKnown));
            $astrologer->astrologerCategoryId = array_map('intval', explode(',', $astrologer->astrologerCategoryId));
            $astrologerTypeIds = $astrologer->astrologer_type ? array_map('intval', explode(',', $astrologer->astrologer_type)) : [];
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
            $category = DB::table('astrologer_categories')
                ->whereIn('id', $astrologer->astrologerCategoryId)
                ->select('name', 'id')
                ->get();
            $astrologerTypeList = DB::table('astrologer_types')
                ->whereIn('id', $astrologerTypeIds)
                ->select('name', 'id')
                ->get();
            $astrologer->allSkill = $allSkill;
            $astrologer->primarySkill = $primarySkill;
            $astrologer->languageKnown = $languageKnown;
            $astrologer->astrologerCategoryId = $category;
            $astrologer->astrologer_type = $astrologerTypeList;

            $register = EmailTemplate::where('name', 'partner_registration')->first();
            if ($register) {
                $logo = DB::table('systemflag')->where('name', 'AdminLogo')->select('value')->first();
                $astrologerName = $astrologer->name;
                $body = str_replace(
                    ['{{$username}}', '{{$logo}}'],
                    [$astrologerName, asset($logo->value)],
                    $register->description
                );
                $body = html_entity_decode($body);
                try {
                    Mail::send([], [], function ($message) use ($astrologer, $register, $body) {
                        $message->from('no-reply@astroremedys.com', 'AstroRemedys');
                        $message->to($astrologer->email)
                            ->subject($register->subject)
                            ->html($body);
                    });
                } catch (\Exception $e) {
                    \Log::error('Mail error', ['error' => $e->getMessage()]);
                }

                // Mail::send([], [], function($message) use ($astrologer, $register, $body) {
                //     $message->from('no-reply@astroremedys.com', 'AstroRemedys')
                //     $message->to($astrologer->email)
                //             ->subject($register->subject)
                //             ->html($body);
                // });
            }

            // Save Services (Puja, Consultation, Reiki) if provided
            if ($req->has('services_json')) {
                $servicesPayload = is_string($req->services_json) ? json_decode($req->services_json, true) : $req->services_json;
                if (is_array($servicesPayload)) {
                    // Save Pujas
                    if (!empty($servicesPayload['pujas'])) {
                        foreach ($servicesPayload['pujas'] as $p) {
                            \App\Models\AstrologerPuja::create([
                                'astrologer_id' => $astrologer->id,
                                'puja_id' => $p['puja_id'],
                                'price' => $p['price'],
                                'duration' => $p['duration'] ?? null,
                                'duration_unit' => $p['duration_unit'] ?? 'minutes',
                                'is_active' => true,
                            ]);
                        }
                    }

                    // Save Consultations
                    if (!empty($servicesPayload['consultations'])) {
                        foreach ($servicesPayload['consultations'] as $c) {
                            \App\Models\AstrologerConsultationService::create([
                                'astrologer_id' => $astrologer->id,
                                'consultation_service_id' => $c['consultation_service_id'],
                                'price' => $c['price'],
                                'duration' => $c['duration'] ?? null,
                                'duration_unit' => $c['duration_unit'] ?? 'minutes',
                                'is_active' => true,
                            ]);
                        }
                    }

                    // Save Reiki
                    if (!empty($servicesPayload['reiki'])) {
                        foreach ($servicesPayload['reiki'] as $r) {
                            \App\Models\AstrologerReikiService::create([
                                'astrologer_id' => $astrologer->id,
                                'reiki_service_id' => $r['reiki_service_id'],
                                'price' => $r['price'],
                                'duration' => $r['duration'] ?? null,
                                'duration_unit' => $r['duration_unit'] ?? 'minutes',
                                'is_active' => true,
                            ]);
                        }
                    }
                }
            }

            DB::commit();
            $astrologer->documentMap = $this->buildDocumentMap($astrologer);
            foreach (['aadhar_card', 'aadhar_card_front_page', 'aadhar_card_back_page', 'aadhar_card_front', 'aadhar_card_back'] as $field) {
                if (!empty($astrologer->$field)) {
                    $astrologer->$field = $this->documentUrl($astrologer->$field);
                }
            }
            return response()->json([
                'message' => 'Astrologer add sucessfully',
                    'success' => true,
                'recordList' => $astrologer,
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            // Safety net for a duplicate that slipped past validateSignupServices (e.g. two requests at once).
            if ($e instanceof \Illuminate\Database\QueryException && str_contains($e->getMessage(), '1062')
                && preg_match('/astrologer_(consultation_services|pujas|reiki_services)/', $e->getMessage())) {
                \Log::warning('Astrologer registration: duplicate service at database level', ['error' => mb_substr($e->getMessage(), 0, 300)]);
                return $this->signupError(400, 'DUPLICATE_SERVICE', 'One of your selected services is listed more than once. Please check your services and try again.');
            }
            return $this->signupServerError($e, 'Astrologer registration failed');
        }
    }

    //Login astrologer
    /**
     * Public POST /api/loginAppAstrologer.
     * Phase 2A: a supplied otp / otp_token is verified server-side (purpose astrologer_login) and a
     * wrong one is rejected. Without one, login proceeds only while ASTRO_LOGIN_REQUIRE_OTP=false
     * (current app builds compare the OTP on the device) and is logged.
     */
    public function loginAstrologer(Request $req)
    {
        if ($req->filled('otp_token') || $req->filled('otp')) {
            $ok = $req->filled('otp_token')
                ? \App\Services\OtpService::consumeToken($req->otp_token, $req->contactNo, 'astrologer_login')
                : \App\Services\OtpService::verify($req->contactNo, $req->otp, 'astrologer_login') === 'ok';
            if (!$ok) {
                return response()->json([
                    'message' => 'Invalid or expired OTP. Please try again.',
                    'status' => 400,
                ], 400);
            }
        } elseif (config('otp.astro_login_require_otp', false)) {
            return response()->json([
                'message' => 'OTP verification is required. Please update the app.',
                'status' => 400,
            ], 400);
        } else {
            Log::warning('Astrologer login without OTP proof (Phase 2A, allowed)', [
                'channel' => $req->contactNo ? 'phone' : ($req->email ? 'email' : 'none'),
                'appVersion' => is_array($req->userDeviceDetails) ? ($req->userDeviceDetails['appVersion'] ?? null) : null,
            ]);
        }

        return $this->loginAstrologerVerified($req);
    }

    /**
     * Internal astrologer login for a caller whose identity was ALREADY verified server-side
     * (website OTP via OtpService or website Google via a verified Firebase ID token). Not routed.
     * Body is the former loginAstrologer implementation.
     */
    public function loginAstrologerVerified(Request $req)
    {
        try {
            $dummyPassword = null; // legacy $credentials below are unused: the token is issued via login($user)

            if ($req->contactNo) {
                $rawContact = trim((string) $req->contactNo);
                $normalizedContact = \App\Support\PhoneNumberNormalizer::normalizeForLookup($rawContact);
                if ($normalizedContact === '') {
                    return response()->json([
                        'status' => 400,
                        'message' => 'Contact No is Not Registered',
                    ], 400);
                }

                $candidates = array_values(array_unique(array_filter([
                    $rawContact,
                    $normalizedContact,
                    '+91' . $normalizedContact,
                    '91' . $normalizedContact,
                    '0' . $normalizedContact,
                ])));

                $credentials = [
                    'contactNo' => $normalizedContact,
                    'password' => $dummyPassword,
                ];

                $astrologer = DB::table('astrologers')
                    ->join('user_roles', 'astrologers.userId', '=', 'user_roles.userId')
                    ->whereIn('astrologers.contactNo', $candidates)
                    ->where('user_roles.roleId', 2)
                    ->where('astrologers.isDelete', false)
                    ->whereNull('astrologers.deleted_at')
                    ->select('astrologers.*')
                    ->get();

                if (count($astrologer) > 1) {
                    return response()->json([
                        'status' => 409,
                        'message' => 'Multiple accounts matched this mobile number. Please contact support.',
                    ], 409);
                }

            } elseif ($req->email) {
                $credentials = [
                    'email' => $req->email,
                    'password' => $dummyPassword,
                ];

                $astrologer = DB::table('astrologers')
                    ->join('user_roles', 'astrologers.userId', '=', 'user_roles.userId')
                    ->where('email', $req->email)
                    // ->where('user_roles.roleId', 2)
                    ->where('astrologers.isDelete', false)
                    ->select('astrologers.*')
                    ->get();
                $userdata = DB::table('users')
                    ->join('user_roles', 'users.id', '=', 'user_roles.userId')
                    ->where('email', $req->email)
                    ->where('user_roles.roleId', 3)
                    ->where('users.isDelete', false)
                    ->select('users.*')
                    ->get();

                if ($userdata && count($userdata) > 0) {
                    return response()->json([
                        'message' => 'This email is already registered in user App',
                        'status' => 400,
                    ], 400);
                }
            }
            if ($astrologer && count($astrologer) > 0) {
                if (!$astrologer[0]->isVerified) {
                    return response()->json([
                        'message' => 'Your Account is not verified by admin',
                        'status' => 400,
                    ], 400);
                }

                $user = BaseUser::where('id', $astrologer[0]->userId)->first();
                if ($user && !$user->password) {
                    // OTP-only account: unusable random password (never a shared default).
                    $user->password = Hash::make(Str::random(64));
                    $user->save();
                }

                // if (!$token = Auth::guard('api')->attempt($credentials)) {
                if (!$token = Auth::guard('api')->login($user)) {
                    return response()->json([
                        'error' => false,
                        'message' => 'Invalid login credentials',
                        'status' => 401,
                    ], 401);
                }

                // Device row is keyed on the logged-in astrologer's own userId (not a contactNo/email join).
                if ($req->userDeviceDetails && is_array($req->userDeviceDetails)) {
                    \App\Services\DeviceTokenService::register($user->id, $req->userDeviceDetails);
                }

                $astrologer[0]->documentMap = $this->buildDocumentMap($astrologer[0]);

                if (!empty($astrologer[0]->profileImage)) {
                    if (!str_starts_with($astrologer[0]->profileImage, 'http')) {
                        $astrologer[0]->profileImage = asset($astrologer[0]->profileImage);
                    }
                }

                foreach (['aadhar_card', 'aadhar_card_front', 'aadhar_card_front_page', 'aadhar_card_back', 'aadhar_card_back_page', 'pan_card', 'certificate', 'certificate_test', 'astro_video'] as $field) {
                    if (!empty($astrologer[0]->$field)) {
                        $astrologer[0]->$field = $this->documentUrl($astrologer[0]->$field);
                    }
                }

                $astrologer[0]->allSkill = array_map('intval', explode(',', $astrologer[0]->allSkill));
                $astrologer[0]->primarySkill = array_map('intval', explode(',', $astrologer[0]->primarySkill));
                $astrologer[0]->languageKnown = array_map('intval', explode(',', $astrologer[0]->languageKnown));
                $astrologer[0]->astrologerCategoryId = array_map('intval', explode(',', $astrologer[0]->astrologerCategoryId));

                $allSkill = DB::table('skills')->whereIn('id', $astrologer[0]->allSkill)->select('name', 'id')->get();
                $primarySkill = DB::table('skills')->whereIn('id', $astrologer[0]->primarySkill)->select('name', 'id')->get();
                $languageKnown = DB::table('languages')->whereIn('id', $astrologer[0]->languageKnown)->select('languageName', 'id')->get();
                $category = DB::table('astrologer_categories')->whereIn('id', $astrologer[0]->astrologerCategoryId)->select('name', 'id')->get();

                $astrologer[0]->allSkill = $allSkill;
                $astrologer[0]->primarySkill = $primarySkill;
                $astrologer[0]->languageKnown = $languageKnown;
                $astrologer[0]->astrologerCategoryId = $category;

                $astrologerTypeIds = !empty($astrologer[0]->astrologer_type) ? array_map('intval', explode(',', $astrologer[0]->astrologer_type)) : [];
                $astrologerTypeList = DB::table('astrologer_types')->whereIn('id', $astrologerTypeIds)->select('name', 'id')->get();
                $astrologer[0]->astrologer_type = $astrologerTypeList;

                $astrologerAvailability = DB::table('astrologer_availabilities')
                    ->where('astrologerId', '=', $astrologer[0]->id)
                    ->get();
                $working = [];
                if ($astrologerAvailability && count($astrologerAvailability) > 0) {
                    $daysOfWeek = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    foreach ($daysOfWeek as $dayName) {
                        $dayAvailability = array_filter($astrologerAvailability->toArray(), function ($entry) use ($dayName) {
                            return $entry->day === $dayName;
                        });

                        $times = [];
                        foreach ($dayAvailability as $avail) {
                            $times[] = [
                                'fromTime' => $avail->fromTime,
                                'toTime' => $avail->toTime,
                            ];
                        }

                        $working[] = [
                            'day' => $dayName,
                            'time' => $times,
                        ];
                    }
                }

                $astrologer[0]->astrologerAvailability = $working;

                // Load Services
                $savedPujas = \App\Models\AstrologerPuja::with('puja')
                    ->where('astrologer_id', $astrologer[0]->id)->where('is_active', true)->get();
                $savedConsultations = \App\Models\AstrologerConsultationService::with('consultationType')
                    ->where('astrologer_id', $astrologer[0]->id)->where('is_active', true)->get();
                $savedReikiServices = \App\Models\AstrologerReikiService::with('reikiService')
                    ->where('astrologer_id', $astrologer[0]->id)->where('is_active', true)->get();

                $astrologer[0]->services = [
                    'pujas' => $savedPujas,
                    'consultations' => $savedConsultations,
                    'reiki' => $savedReikiServices,
                ];

                return $this->respondWithTokenApp($token, $astrologer);
            } else {
                return response()->json([
                    'status' => 400,
                    'message' => $req->contactNo ? 'Contact No is Not Registered' : 'Email is Not Registered',
                ], 400);
            }

        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    protected function respondWithTokenApp($token, $id)
    {
        try {
            return response()->json([
                'success' => true,
                'token' => $token,
                'token_type' => 'Bearer',
                'status' => 200,
                'recordList' => $id,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Get all the data of the astrologer
    public function getAstrologer(Request $req)
    {
        try {

            $boostCutoff = Carbon::now()->subHours(24);
            $astrologerQuery = Astrologer::query()
                ->select('astrologers.*', DB::raw('
                    (CASE WHEN abp.astrologer_id IS NOT NULL THEN 1 ELSE 0 END) as is_boosted,
                    COALESCE(AVG(user_reviews.rating), 0) as rating
                '))
                ->leftJoin('astrologer_boosted_profiles as abp', function ($join) use ($boostCutoff) {
                    $join->on('astrologers.id', '=', 'abp.astrologer_id')
                        ->where('abp.boosted_datetime', '>=', $boostCutoff);
                })
                ->leftJoin('user_reviews', function ($join) {
                    $join->on('astrologers.id', '=', 'user_reviews.astrologerId')
                        ->where(fn($q) => $q->whereNull('user_reviews.isActive')->orWhere('user_reviews.isActive', 1))
                        ->where(fn($q) => $q->whereNull('user_reviews.isDelete')->orWhere('user_reviews.isDelete', 0));
                })
                ->where([
                    // ['astrologers.isActive', true],
                    ['astrologers.isVerified', true],
                    ['astrologers.isDelete', false]
                ])
                ->whereNotIn('astrologers.id', function ($query) use ($req) {
                    $query->select('astrologerId')
                        ->from('blockastrologer')
                        ->where('userId', '=', $req->userId);
                })
                ->excludeTestProfiles()
                ->groupBy('astrologers.id');

            // Search functionality
            if ($s = trim($req->input('s'))) {
                $matchingSkillIds = DB::table('skills')->where('name', 'LIKE', "%{$s}%")->pluck('id')->toArray();
                $matchingCatIds = DB::table('astrologer_categories')->where('name', 'LIKE', "%{$s}%")->pluck('id')->toArray();
                $matchingLangIds = DB::table('languages')->where('languageName', 'LIKE', "%{$s}%")->pluck('id')->toArray();
                $matchingTypeIds = DB::table('astrologer_types')->where('name', 'LIKE', "%{$s}%")->pluck('id')->toArray();
                $matchingTypeNames = DB::table('astrologer_types')->where('name', 'LIKE', "%{$s}%")->pluck('name')->toArray();

                $astrologerQuery->where(function ($q) use ($s, $matchingSkillIds, $matchingCatIds, $matchingLangIds, $matchingTypeIds, $matchingTypeNames) {
                    $q->where('astrologers.name', 'LIKE', "%{$s}%")
                      ->orWhere('astrologers.displayName', 'LIKE', "%{$s}%")
                      ->orWhere('astrologers.loginBio', 'LIKE', "%{$s}%")
                      ->orWhere('astrologers.primarySkill', 'LIKE', "%{$s}%")
                      ->orWhere('astrologers.allSkill', 'LIKE', "%{$s}%")
                      ->orWhere('astrologers.astrologerCategoryId', 'LIKE', "%{$s}%")
                      ->orWhere('astrologers.astrologer_type', 'LIKE', "%{$s}%")
                      ->orWhere('astrologers.languageKnown', 'LIKE', "%{$s}%");

                    foreach ($matchingSkillIds as $skillId) {
                        $q->orWhereRaw("FIND_IN_SET(?, astrologers.primarySkill)", [$skillId])
                          ->orWhereRaw("FIND_IN_SET(?, astrologers.allSkill)", [$skillId]);
                    }

                    foreach ($matchingCatIds as $catId) {
                        $q->orWhereRaw("FIND_IN_SET(?, astrologers.astrologerCategoryId)", [$catId]);
                    }

                    foreach ($matchingLangIds as $langId) {
                        $q->orWhereRaw("FIND_IN_SET(?, astrologers.languageKnown)", [$langId]);
                    }

                    foreach ($matchingTypeIds as $tId) {
                        $q->orWhereRaw("FIND_IN_SET(?, astrologers.astrologer_type)", [$tId]);
                    }

                    foreach ($matchingTypeNames as $tName) {
                        $q->orWhereRaw("FIND_IN_SET(?, astrologers.astrologer_type)", [$tName]);
                    }
                });
            }


            if ($req->inRandom) {
                $astrologerQuery->orderByRaw('
                CASE
                    WHEN abp.astrologer_id IS NOT NULL THEN 1
                    ELSE 2
                END
                ')->orderByRaw('
                    CASE
                        WHEN (astrologers.chatStatus = "Online" OR astrologers.callStatus = "Online") AND astrologers.last_seen_at >= NOW() - INTERVAL ' . config('app.astrologer_online_timeout', 180) . ' SECOND THEN 1
                        ELSE 2
                    END
                ')
                    ->inRandomOrder();

            } else {
                $astrologerQuery->orderByRaw('
                    CASE
                        WHEN abp.astrologer_id IS NOT NULL THEN 1
                        ELSE 2
                    END
                ')->orderByRaw('
                    CASE
                        WHEN (astrologers.chatStatus = "Online" OR astrologers.callStatus = "Online") AND astrologers.last_seen_at >= NOW() - INTERVAL ' . config('app.astrologer_online_timeout', 180) . ' SECOND THEN 1
                        ELSE 2
                    END
                ')->orderBy('rating', 'DESC');
            }


            // if ($req->startIndex >= 0 && $req->fetchRecord) {
            //     $astrologerQuery->skip($req->startIndex);
            //     $astrologerQuery->take($req->fetchRecord);
            // }

            $astrologer = $astrologerQuery->paginate($req->fetchRecord);

            $customerIdForFree = $req->userId ? (int) $req->userId : (Auth::guard('api')->check() ? (int) Auth::guard('api')->id() : null);
            $usedFreeMap = \App\Services\ChatFreeTrialService::usedAstrologerMapForCustomer($customerIdForFree);
            $isFreeAvailable = \App\Services\ChatFreeTrialService::isFreeAvailableForAstrologer($customerIdForFree, 0, $usedFreeMap);

            // Set isFreeAvailable property per astrologer
            foreach ($astrologer as $astro) {
                $displayName = !empty($astro->displayName) ? $astro->displayName : $astro->name;
                $astro->displayName = $displayName;
                $astro->name = $displayName;
                $astro->isFreeAvailable = \App\Services\ChatFreeTrialService::isFreeAvailableForAstrologer($customerIdForFree, (int) $astro->id, $usedFreeMap);
                // $course=DB::table('course_orders')->where('astrologerId', '=', $astro->id)->join('courses','courses.id','course_orders.course_id')->where('course_completion_status','completed')->select('courses.course_badge')->get();
                // $astro['courseBadges'] = $course;

                $astro->profileImage = $astro->profileImage ? asset($astro->profileImage) : null;
                foreach (self::DOCUMENT_FIELDS as $field) {
                    $astro->$field = null; // public list: identity documents are never included
                }

                $astro->chat_discounted_rate = $astro->isDiscountedPrice
                    ? ($astro->reportRate - ($astro->reportRate * $astro->chat_discount / 100))
                    : 0;

                $astro->chat_charge = $astro->reportRate;

                $astro->audio_discounted_rate = $astro->isDiscountedPrice
                    ? ($astro->charge - ($astro->charge * $astro->audio_discount / 100))
                    : 0;

                $astro->video_discounted_rate = $astro->isDiscountedPrice
                    ? ($astro->videoCallRate - ($astro->videoCallRate * $astro->video_discount / 100))
                    : 0;


            }
            $astro = [];
            if ($req->astrologerCategoryId) {
                $category = $req->astrologerCategoryId;
                for ($i = 0; $i < count($astrologer); $i++) {
                    $categoryAstrologer =
                        array_filter(
                            json_decode(json_encode(
                                array_map(
                                    'intval',
                                    explode(',', $astrologer[$i]->astrologerCategoryId)
                                )
                            )),
                            function ($event) use ($category) {
                                return $event === $category;
                            }
                        );
                    if ($categoryAstrologer && count($categoryAstrologer) > 0) {
                        array_push($astro, $astrologer[$i]);
                    }

                }
                $astrologer = $astro;
            }
            $isFilter = false;
            if ($req->filterData) {
                if (
                    array_key_exists('skills', $req->filterData) && $req->filterData['skills']
                    && count($req->filterData['skills']) > 0
                ) {
                    $isFilter = true;
                    $skillAstrologer = [];
                    for ($i = 0; $i < count($astrologer); $i++) {
                        $allSkill = array_map('intval', explode(',', $astrologer[$i]->allSkill));
                        foreach ($req->filterData['skills'] as $skill) {
                            $all =
                                array_filter(
                                    json_decode(json_encode(array_map(
                                        'intval',
                                        explode(',', $astrologer[$i]->allSkill)
                                    ))),
                                    function ($event) use ($skill) {
                                        return $event === $skill;
                                    }
                                );
                            if ($all && count($all) > 0) {
                                $ast = $astrologer[$i];
                                $allastro = array_filter($skillAstrologer, function ($event) use ($ast) {
                                    return $event->id === $ast->id;
                                });
                                if (!($allastro && count($allastro) > 0)) {
                                    array_push($skillAstrologer, $astrologer[$i]);
                                }

                            }
                        }
                    }
                    $astrologer = $skillAstrologer;
                }
                if (
                    array_key_exists('languageKnown', $req->filterData)
                    && $req->filterData['languageKnown'] && count($req->filterData['languageKnown']) > 0
                ) {
                    $isFilter = true;
                    $languageAstrologer = [];
                    for ($i = 0; $i < count($astrologer); $i++) {
                        $languages = array_map('intval', explode(',', $astrologer[$i]->languageKnown));
                        foreach ($req->filterData['languageKnown'] as $language) {
                            $all =
                                array_filter(
                                    json_decode(json_encode(array_map(
                                        'intval',
                                        explode(',', $astrologer[$i]->languageKnown)
                                    ))),
                                    function ($event) use ($language) {
                                        return $event === $language;
                                    }
                                );
                            if ($all && count($all) > 0) {
                                $ast = $astrologer[$i];
                                $allastro = array_filter($languageAstrologer, function ($event) use ($ast) {
                                    return $event->id === $ast->id;
                                });
                                if (!($allastro && count($allastro) > 0)) {
                                    array_push($languageAstrologer, $astrologer[$i]);
                                }

                            }
                        }
                    }
                    $astrologer = $languageAstrologer;
                }
                if (
                    array_key_exists('gender', $req->filterData)
                    && $req->filterData['gender'] && count($req->filterData['gender']) > 0
                ) {
                    $isFilter = true;
                    $genderAstrologer = [];
                    for ($j = 0; $j < count($req->filterData['gender']); $j++) {
                        for ($i = 0; $i < count($astrologer); $i++) {
                            if ($astrologer[$i]->gender == $req->filterData['gender'][$j]) {
                                array_push($genderAstrologer, $astrologer[$i]);
                            }
                        }
                    }
                    $astrologer = $genderAstrologer;
                }
                if (
                    array_key_exists('country', $req->filterData)
                    && $req->filterData['country'] && count($req->filterData['country']) > 0
                ) {
                    $isFilter = true;
                    $countryAstrologer = [];
                    for ($i = 0; $i < count($astrologer); $i++) {
                        if ($req->filterData['country'][0] == 'India') {
                            if ($astrologer[$i]->country == 'India') {
                                array_push($countryAstrologer, $astrologer[$i]);
                            }
                        } else {
                            if ($astrologer[$i]->country != 'India') {
                                array_push($countryAstrologer, $astrologer[$i]);
                            }
                        }
                    }
                    $astrologer = $countryAstrologer;
                }
                if (
                    array_key_exists('astrologer_type', $req->filterData)
                    && $req->filterData['astrologer_type'] && count($req->filterData['astrologer_type']) > 0
                ) {
                    $isFilter = true;
                    $typeAstrologer = [];
                    for ($i = 0; $i < count($astrologer); $i++) {
                        foreach ($req->filterData['astrologer_type'] as $type) {
                            $all = array_filter(
                                explode(',', (string) $astrologer[$i]->astrologer_type),
                                function ($event) use ($type) {
                                    return trim($event) == trim($type);
                                }
                            );
                            if ($all && count($all) > 0) {
                                $ast = $astrologer[$i];
                                $allastro = array_filter($typeAstrologer, function ($event) use ($ast) {
                                    return $event->id === $ast->id;
                                });
                                if (!($allastro && count($allastro) > 0)) {
                                    array_push($typeAstrologer, $astrologer[$i]);
                                }
                            }
                        }
                    }
                    $astrologer = $typeAstrologer;
                }
            }

            if ($req->sortBy == 'experienceHighToLow') {
                $astrologers = collect($astrologer)->sortBy('experienceInYears')->reverse()->toArray();
                $astrologer = [];
                foreach ($astrologers as $astro) {
                    array_push($astrologer, $astro);
                }
            }
            if ($req->sortBy == 'experienceLowToHigh') {
                $astrologers = collect($astrologer)->sortBy('experienceInYears')->toArray();
                $astrologer = [];
                foreach ($astrologers as $astro) {
                    array_push($astrologer, $astro);
                }
            }
            if ($req->sortBy == 'ordersHighToLow') {
                $astrologers = collect($astrologer)->sortBy('totalOrder')->reverse()->toArray();
                $astrologer = [];
                foreach ($astrologers as $astro) {
                    array_push($astrologer, $astro);
                }
            }
            if ($req->sortBy == 'ordersLowToHigh') {
                $astrologers = collect($astrologer)->sortBy('totalOrder')->toArray();
                $astrologer = [];
                foreach ($astrologers as $astro) {
                    array_push($astrologer, $astro);
                }
            }
            if ($req->sortBy == 'priceHighToLow') {
                $astrologers = collect($astrologer)->sortBy('charge')->reverse()->toArray();
                $astrologer = [];
                foreach ($astrologers as $astro) {
                    array_push($astrologer, $astro);
                }
            }
            if ($req->sortBy == 'priceLowToHigh') {
                $astrologers = collect($astrologer)->sortBy('charge')->toArray();
                $astrologer = [];
                foreach ($astrologers as $astro) {
                    array_push($astrologer, $astro);
                }
            }
            if ($req->sortBy == 'reportPriceLowToHigh') {
                $astrologers = collect($astrologer)->sortBy('reportRate')->toArray();
                $astrologer = [];
                foreach ($astrologers as $astro) {
                    array_push($astrologer, $astro);
                }
            }
            if ($req->sortBy == 'reportPriceHighToLow') {
                $astrologers = collect($astrologer)->sortBy('reportRate')->reverse()->toArray();
                $astrologer = [];
                foreach ($astrologers as $astro) {
                    array_push($astrologer, $astro);
                }
            }
            $astrologerCount = Astrologer::applyExcludeTestProfiles(
                DB::table('astrologers')->where('isVerified', 1)->where('isDelete', 0)
            )->count();
            if ($req->astrologerCategoryId) {
                $astrologerCount = count($astrologer);
            }

            // if ($req->startIndex >= 0 && $req->fetchRecord) {
            //     if ((!Req::exists('sortBy') || $req->sortBy == null)
            //         && !$isFilter && !$req->astrologerCategoryId) {
            //         $astrologer = array_slice(json_decode($astrologer), $req->startIndex, $req->fetchRecord);
            //     } else {
            //         $astrologer = array_slice($astrologer, $req->startIndex, $req->fetchRecord);
            //     }
            // }
            $astr = [];

            if ($astrologer && count($astrologer) > 0) {
                if (!Req::exists('sortBy') || $req->sortBy == null) {
                    foreach ($astrologer as $astro) {
                        $review = \App\Services\ReviewService::scopeVisible(DB::table('user_reviews'))
                            ->where('astrologerId', '=', $astro->id)
                            ->get();

                        $astro->rating = 0;
                        if ($review && count($review) > 0) {
                            $avgRating = 0;
                            foreach ($review as $re) {
                                $avgRating += $re->rating;
                            }
                            $avgRating = $avgRating / count($review);
                            $astro->rating = $avgRating;
                        }



                        $astrologerCategory = array_map('intval', explode(',', $astro->astrologerCategoryId));
                        $allSkill = array_map('intval', explode(',', $astro->allSkill));
                        $primarySkill = array_map('intval', explode(',', $astro->primarySkill));
                        $languages = array_map('intval', explode(',', $astro->languageKnown));
                        $astrologerTypeIds = $astro->astrologer_type ? array_map('intval', explode(',', $astro->astrologer_type)) : [];
                        $astro->reviews = $review ? count($review) : 0;

                        $allSkill = DB::table('skills')
                            ->whereIn('id', $allSkill)
                            ->select('name')
                            ->get();
                        $skill = $allSkill->pluck('name')->all();
                        $primarySkill = DB::table('skills')
                            ->whereIn('id', $primarySkill)
                            ->select('name')
                            ->get();
                        $primary = $primarySkill->pluck('name')->all();
                        $astrologerCategory = DB::table('astrologer_categories')
                            ->whereIn('id', $astrologerCategory)
                            ->select('name')
                            ->get();
                        $astrologerCategories = $astrologerCategory->pluck('name')->all();
                        $languageKnown = DB::table('languages')
                            ->whereIn('id', $languages)
                            ->select('languageName')
                            ->get();
                        $languageKnowns = $languageKnown->pluck('languageName')->all();

                        $astrologerTypeData = DB::table('astrologer_types')
                            ->whereIn('id', $astrologerTypeIds)
                            ->select('name')
                            ->get();
                        $astrologerTypeNames = $astrologerTypeData->pluck('name')->all();

                        $astro->languageKnown = implode(",", $languageKnowns);
                        $astro->astrologerCategory = implode(",", $astrologerCategories);
                        $astro->allSkill = implode(",", $skill);
                        $astro->primarySkill = implode(",", $primary);
                        $astro->astrologer_type = implode(",", $astrologerTypeNames);
                        array_push($astr, $astro);
                    }
                } else {
                    foreach ($astrologer as $astro) {
                        $review = \App\Services\ReviewService::scopeVisible(DB::table('user_reviews'))
                            ->where('astrologerId', '=', $astro['id'])
                            ->get();
                        $astro['rating'] = 0;
                        if ($review && count($review) > 0) {
                            $avgRating = 0;
                            foreach ($review as $re) {
                                $avgRating += $re->rating;
                            }
                            $avgRating = $avgRating / count($review);
                            $astro['rating'] = $avgRating;
                        }

                        $astrologerCategory = array_map('intval', explode(',', $astro['astrologerCategoryId']));
                        $allSkill = array_map('intval', explode(',', $astro['allSkill']));
                        $primarySkill = array_map('intval', explode(',', $astro['primarySkill']));
                        $languages = array_map('intval', explode(',', $astro['languageKnown']));
                        $astrologerTypeIds = !empty($astro['astrologer_type']) ? array_map('intval', explode(',', $astro['astrologer_type'])) : [];
                        $astro['reviews'] = $review ? count($review) : 0;

                        $allSkill = DB::table('skills')
                            ->whereIn('id', $allSkill)
                            ->select('name')
                            ->get();
                        $skill = $allSkill->pluck('name')->all();
                        $primarySkill = DB::table('skills')
                            ->whereIn('id', $primarySkill)
                            ->select('name')
                            ->get();
                        $primary = $primarySkill->pluck('name')->all();
                        $astrologerCategory = DB::table('astrologer_categories')
                            ->whereIn('id', $astrologerCategory)
                            ->select('name')
                            ->get();
                        $astrologerCategories = $astrologerCategory->pluck('name')->all();
                        $languageKnown = DB::table('languages')
                            ->whereIn('id', $languages)
                            ->select('languageName')
                            ->get();
                        $languageKnowns = $languageKnown->pluck('languageName')->all();

                        $astrologerTypeData = DB::table('astrologer_types')
                            ->whereIn('id', $astrologerTypeIds)
                            ->select('name')
                            ->get();
                        $astrologerTypeNames = $astrologerTypeData->pluck('name')->all();

                        $astro['languageKnown'] = implode(",", $languageKnowns);
                        $astro['astrologerCategory'] = implode(",", $astrologerCategories);
                        $astro['allSkill'] = implode(",", $skill);
                        $astro['primarySkill'] = implode(",", $primary);
                        $astro['astrologer_type'] = implode(",", $astrologerTypeNames);


                        array_push($astr, $astro);
                    }
                }

            }
            if (Req::exists('sortBy') || $req->sortBy != null) {
                $astrologer = $astr;
            }
            if ($req->sortBy == 'rating') {
                $astrologer = collect($astrologer)->sortBy('rating')->reverse()->toArray();
            }
            foreach ($astrologer as &$astro) {
                if ($req->sortBy) {
                    $displayName = !empty($astro['displayName']) ? $astro['displayName'] : ($astro['name'] ?? '');
                    $astro['displayName'] = $displayName;
                    $astro['name'] = $displayName;
                    $astro['isFreeAvailable'] = \App\Services\ChatFreeTrialService::isFreeAvailableForAstrologer($customerIdForFree, (int) ($astro['id'] ?? 0), $usedFreeMap);
                } else {
                    $displayName = !empty($astro->displayName) ? $astro->displayName : $astro->name;
                    $astro->displayName = $displayName;
                    $astro->name = $displayName;
                    $astro->isFreeAvailable = \App\Services\ChatFreeTrialService::isFreeAvailableForAstrologer($customerIdForFree, (int) $astro->id, $usedFreeMap);
                }
            }
            unset($astro);
            return response()->json([
                'recordList' => $astrologer,
                'status' => 200,
                'totalCount' => $astrologerCount,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }


    // Heartbeat
    public function heartbeat(Request $req)
    {
        try {
            // Resolve the JWT the same way api.auth does (the bare 'api' guard looks users up by contactNo, not id)
            $authUser = resolveUserAndToken($req)['user'] ?? Auth::guard('api')->user();
            if (!$authUser) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $userId = $authUser->id;

            $astrologer = Astrologer::where('userId', $userId)->first();
            if (!$astrologer) {
                return response()->json(['error' => 'Astrologer not found', 'status' => 404], 404);
            }

            // Resume detection (ASTRO_ONLINE_NOTIFY_ON_RESUME): the app does not call addStatus/addCallStatus when it
            // is reopened, so "back online" = first heartbeat after more than app.astrologer_online_timeout seconds
            // of silence. The conditional UPDATE is atomic (InnoDB row lock + re-checked WHERE): of several
            // concurrent heartbeats only one can move last_seen_at from stale to fresh, so only one sees $resumed.
            $resumed = false;
            if (config('astrologer_online.notify_on_resume', false)) {
                try {
                    $timeout = max(1, (int) config('app.astrologer_online_timeout', 180));
                    $resumed = DB::table('astrologers')
                        ->where('id', $astrologer->id)
                        ->where(function ($q) use ($timeout) {
                            $q->whereNull('last_seen_at')->orWhere('last_seen_at', '<', now()->subSeconds($timeout));
                        })
                        ->update(['last_seen_at' => now()]) === 1;
                } catch (\Throwable $e) {
                    $resumed = false;
                    Log::warning('Heartbeat resume check failed', ['astrologerId' => $astrologer->id, 'error' => class_basename($e)]);
                }
            }

            $astrologer->last_seen_at = now();
            $astrologer->save();

            if ($resumed) {
                try {
                    $isOnline = fn($v) => strtolower(trim((string) $v)) === 'online';
                    // Online only: Busy (in a session) and Offline/Offline never notify. Active/verified, the 30-minute
                    // cooldown (Redis SET NX, shared with the manual toggle), topic + customer-device delivery are
                    // all inside broadcast(), which never throws.
                    if ($isOnline($astrologer->chatStatus) || $isOnline($astrologer->callStatus)) {
                        \App\Services\AstrologerOnlineNotifier::broadcast((int) $astrologer->id, 'heartbeat_resume');
                    }
                } catch (\Throwable $e) {
                    Log::error('Heartbeat resume notification failed', ['astrologerId' => $astrologer->id, 'error' => class_basename($e)]);
                }
            }

            return response()->json([
                'message' => 'Heartbeat updated',
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Update astrologer
    public function updateAstrologer(Request $req)
    {
        Log::info('Astrologer profile update request received', [
            'id' => $req->input('id'),
            'userId' => $req->input('userId'),
            'fileKeys' => array_keys($req->allFiles()),
            'contentLength' => $req->header('content-length'),
        ]);

        try {
            $authUser = $req->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
            if (!$authUser && function_exists('resolveUserAndToken')) {
                $authUser = resolveUserAndToken($req)['user'] ?? null;
            }
            if (!$authUser) {
                return response()->json([
                    'status' => 401,
                    'message' => 'Unauthorized',
                ], 401);
            }

            $ownedAstrologer = Astrologer::where('userId', (int) $authUser->id)
                ->where('isDelete', 0)
                ->first();

            if (
                ($req->filled('userId') && (int) $req->input('userId') !== (int) $authUser->id)
                || ($req->filled('id') && (!$ownedAstrologer || (int) $req->input('id') !== (int) $ownedAstrologer->id))
            ) {
                Log::warning('updateAstrologer: cross-account modification blocked', [
                    'auth_user_id' => (int) $authUser->id,
                    'requested_user_id' => $req->input('userId'),
                    'requested_astrologer_id' => $req->input('id'),
                ]);
                return response()->json([
                    'status' => 403,
                    'message' => 'Forbidden: you can only update your own astrologer profile.',
                ], 403);
            }

            if (!$ownedAstrologer) {
                return response()->json([
                    'message' => 'Astrologer is not found',
                    'status' => 404,
                ], 404);
            }

            // Map alternative field names to database columns
            if ($req->has('display_name')) $req->merge(['displayName' => $req->input('display_name')]);
            if ($req->has('displayName')) $req->merge(['displayName' => $req->input('displayName')]);
            if ($req->has('callCharge')) $req->merge(['charge' => $req->input('callCharge')]);
            if ($req->has('call_charge')) $req->merge(['charge' => $req->input('call_charge')]);
            if ($req->has('videoCallCharge')) $req->merge(['videoCallRate' => $req->input('videoCallCharge')]);
            if ($req->has('video_call_charge')) $req->merge(['videoCallRate' => $req->input('video_call_charge')]);
            if ($req->has('chatCharge')) $req->merge(['reportRate' => $req->input('chatCharge')]);
            if ($req->has('chat_charge')) $req->merge(['reportRate' => $req->input('chat_charge')]);
            if ($req->has('astrologerType')) $req->merge(['astrologer_type' => $req->input('astrologerType')]);

            $data = $req->only(
                'id',
                'userId',
                'name',
                'displayName',
                'email',
                'contactNo',
                'gender',
                'birthDate',
                'primarySkill',
                'allSkill',
                'languageKnown',
                'profileImage',
                'charge',
                'experienceInYears',
                'dailyContribution',
                'isWorkingOnAnotherPlatform',
                'whyOnBoard',
                'interviewSuitableTime',
                'mainSourceOfBusiness',
                'highestQualification',
                'degree',
                'college',
                'learnAstrology',
                'astrologerCategoryId',
                'instaProfileLink',
                'facebookProfileLink',
                'linkedInProfileLink',
                'youtubeChannelLink',
                'websiteProfileLink',
                'isAnyBodyRefer',
                'minimumEarning',
                'maximumEarning',
                'loginBio',
                'NoofforeignCountriesTravel',
                'currentlyworkingfulltimejob',
                'goodQuality',
                'biggestChallenge',
                'whatwillDo',
                'isVerified',
                'whatsappNo',
                'pancardNo',
                'aadharNo',
                'ifscCode',
                'bankBranch',
                'bankName',
                'accountType',
                'accountNumber',
                'astrologer_type',
            );

            $user = User::find((int) $authUser->id);
            if (!$user) {
                return response()->json([
                    'status' => 401,
                    'message' => 'Unauthorized',
                ], 401);
            }

            $req->merge([
                'id' => (int) $ownedAstrologer->id,
                'userId' => (int) $authUser->id,
            ]);
            $data['id'] = (int) $ownedAstrologer->id;
            $data['userId'] = (int) $authUser->id;

            $existingNormalizedContact = \App\Support\PhoneNumberNormalizer::normalizeForLookup(
                (string) ($ownedAstrologer->contactNo ?? $user->contactNo ?? '')
            );

            $validator = Validator::make($data, [
                'id' => 'required',
                'userId' => 'required',
                'astrologerCategoryId' => 'required',
                'name' => 'required|string',
                'displayName' => 'nullable|string',
                'contactNo' => [
                    'required',
                    function ($attribute, $value, $fail) use ($user, $existingNormalizedContact) {
                        $normalized = \App\Support\PhoneNumberNormalizer::normalizeIndianMobile((string) $value);
                        if ($normalized === null) {
                            $fail('Please enter a valid 10-digit mobile number starting with 6-9.');
                            return;
                        }
                        if ($normalized !== $existingNormalizedContact
                            && \App\Support\PhoneAccountLookup::astrologerContactExists($normalized, (int) $user->id)) {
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
                'email' => 'required|email|unique:users,email,' . $user->id . ',id,deleted_at,NULL',
                'gender' => 'required',
                'birthDate' => 'required',
                'dailyContribution' => 'required',
                'languageKnown' => 'required',
                'primarySkill' => 'nullable',
                'allSkill' => 'nullable',
                'interviewSuitableTime' => 'nullable',
                'mainSourceOfBusiness' => 'nullable',
                'minimumEarning' => 'nullable',
                'maximumEarning' => 'nullable',
                'charge' => 'nullable',
                'whyOnBoard' => 'nullable',
                'highestQualification' => 'nullable',
                'whatsappNo' => 'required',
                'aadharNo' => 'required',
                'pancardNo' => 'required',
                'ifscCode' => 'required',
                'bankBranch' => 'required',
                'bankName' => 'required',
                'accountNumber' => 'required',
            ]);

            if ($validator->fails()) {
                DB::rollback();
                
                $formattedErrors = [];
                foreach ($validator->messages()->toArray() as $key => $messages) {
                    $formattedErrors[$key] = $messages[0];
                }

                return response()->json([
                    'error' => $formattedErrors,
                    'status' => 400,
                ], 400);
            }

            // Handle astrologer profile image (local or external)

            $time = now()->timestamp;

            $path = $user->profileImage ?? null; // default to existing image

            // if (!empty($req->profileImage)) {

            //     // --- Case 1: Image uploaded via form (multipart/form-data) ---
//     if ($req->hasFile('profileImage')) {
//         $file = $req->file('profileImage');
//         $imageContent = file_get_contents($file->getRealPath());
//         $extension = $file->getClientOriginalExtension() ?? 'png';
//     }
//     // --- Case 2: Image uploaded via API (base64 encoded) ---
//     else {
//         $imageData = $req->profileImage;

            //         if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $matches)) {
//             $extension = strtolower($matches[1]);
//             $imageData = substr($imageData, strpos($imageData, ',') + 1);
//         } else {
//             $extension = 'png';
//         }

            //         $imageContent = base64_decode($imageData);

            //         if ($imageContent === false) {
//             return response()->json(['error' => 'Invalid base64 image data'], 400);
//         }
//     }

            //     // --- Generate filename and upload ---
//     $time = now()->timestamp;
//     $imageName = 'astrologer_' . $req->id . '_' . $time . '.' . $extension;

            //     try {
//         $path = \App\Helpers\StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'profile');
//     } catch (Exception $ex) {
//         return response()->json(['error' => $ex->getMessage()], 400);
//     }
// }

            if ($req->hasFile('profileImage')) {
                $file = $req->file('profileImage');
                $imageName = 'astrologer_' . $user->id . '_' . $time . '.' . $file->getClientOriginalExtension();
                try {
                    $path = StorageHelper::uploadToActiveStorage(file_get_contents($file->getRealPath()), $imageName, 'profile');
                } catch (Exception $ex) {
                    return response()->json(['error' => $ex->getMessage(), 'status' => 500], 500);
                }
            } else
                if ($req->profileImage) {
                    if (Str::contains($req->profileImage, 'storage')) {
                        $path = $req->profileImage;
                    } else {
                        $imageName = 'astrologer_' . $user->id . '_' . $time . '.png';
                        try {
                            $path = StorageHelper::uploadToActiveStorage(base64_decode($req->profileImage), $imageName, 'profile');
                            \App\Helpers\MediaStorage::delete($user->profileImage);
                        } catch (Exception $ex) {
                            return response()->json(['error' => $ex->getMessage(), 'status' => 500], 500);
                        }
                    }
                }

            // For Web file upload




            $normalizedContact = \App\Support\PhoneNumberNormalizer::normalizeIndianMobile((string) $req->contactNo)
                ?? trim((string) $req->contactNo);
            $contactChanged = ($normalizedContact !== $existingNormalizedContact);

            $txOutcome = \App\Support\ProfileUniquenessLock::withLock('astro_contact_' . $normalizedContact, function () use ($req, $user, $ownedAstrologer, $normalizedContact, $contactChanged, $path) {
                return DB::transaction(function () use ($req, $user, $ownedAstrologer, $normalizedContact, $contactChanged, $path) {
                    if ($contactChanged && \App\Support\PhoneAccountLookup::astrologerContactExists($normalizedContact, (int) $user->id)) {
                        return ['conflict' => 'The contact no has already been taken.'];
                    }

                    $user->name = $req->name;
                    $user->contactNo = $normalizedContact;
                    $user->email = $req->email;
                    $user->birthDate = $req->birthDate;
                    $user->profile = $path;
                    $user->gender = $req->gender;
                    $user->location = $req->currentCity;
                    $user->countryCode = $req->countryCode;
                    $user->update();

                    $slug = Str::slug($req->name, '-');
                    $originalSlug = $slug;
                    $counter = 1;
                    while (DB::table('astrologers')->where('slug', $slug)->where('id', '!=', $ownedAstrologer->id)->exists()) {
                        $slug = $originalSlug . '-' . $counter;
                        $counter++;
                    }

                    $astrologer = Astrologer::where('id', (int) $ownedAstrologer->id)
                        ->where('userId', (int) $user->id)
                        ->first();
                    if (!$astrologer) {
                        return ['not_found' => true];
                    }

                    $astrologer->name = $req->name;
                    if ($req->has('displayName')) {
                        $astrologer->displayName = !empty($req->displayName) ? $req->displayName : $req->name;
                    }
                    $astrologer->slug = $slug;
                    $astrologer->userId = (int) $user->id;
                    $astrologer->email = $req->email;
                    $astrologer->contactNo = $normalizedContact;
                $astrologer->gender = $req->gender;
                $astrologer->birthDate = $req->birthDate;
                $astrologer->primarySkill = $req->primarySkill ? implode(',', array_column($req->primarySkill, 'id')) : null;
                $astrologer->allSkill = $req->allSkill ? implode(',', array_column($req->allSkill, 'id')) : null;
                $astrologer->languageKnown = implode(',', array_column($req->languageKnown, 'id'));
                $astrologer->profileImage = $path;
                $astrologer->charge = $req->charge;
                $astrologer->experienceInYears = $req->experienceInYears;
                $astrologer->dailyContribution = $req->dailyContribution;
                $astrologer->hearAboutAstroguru = $req->hearAboutAstroguru;
                $astrologer->isWorkingOnAnotherPlatform = $req->isWorkingOnAnotherPlatform;
                $astrologer->whyOnBoard = $req->whyOnBoard;
                $astrologer->interviewSuitableTime = $req->interviewSuitableTime;
                $astrologer->currentCity = $req->currentCity;
                $astrologer->mainSourceOfBusiness = $req->mainSourceOfBusiness;
                $astrologer->highestQualification = $req->highestQualification;
                $astrologer->degree = $req->degree;
                $astrologer->college = $req->college;
                $astrologer->learnAstrology = $req->learnAstrology;
                $astrologer->astrologerCategoryId = implode(',', array_column($req->astrologerCategoryId, 'id'));
                $astrologer->instaProfileLink = $req->instaProfileLink;
                $astrologer->linkedInProfileLink = $req->linkedInProfileLink;
                $astrologer->facebookProfileLink = $req->facebookProfileLink;
                $astrologer->websiteProfileLink = $req->websiteProfileLink;
                $astrologer->youtubeChannelLink = $req->youtubeChannelLink;
                $astrologer->isAnyBodyRefer = $req->isAnyBodyRefer;
                $astrologer->minimumEarning = $req->minimumEarning;
                $astrologer->maximumEarning = $req->maximumEarning;
                $astrologer->loginBio = $req->loginBio;
                $astrologer->NoofforeignCountriesTravel = $req->NoofforeignCountriesTravel;
                $astrologer->currentlyworkingfulltimejob = $req->currentlyworkingfulltimejob;
                $astrologer->goodQuality = $req->goodQuality;
                $astrologer->biggestChallenge = $req->biggestChallenge;
                $astrologer->whatwillDo = $req->whatwillDo;
                $astrologer->videoCallRate = $req->videoCallRate;
                $astrologer->reportRate = $req->reportRate ? $req->reportRate : 0;
                $astrologer->nameofplateform = $req->nameofplateform;
                $astrologer->monthlyEarning = $req->monthlyEarning;
                $astrologer->referedPerson = $req->referedPerson;
                $astrologer->charge_usd = $req->charge_usd;
                $astrologer->videoCallRate_usd = $req->videoCallRate_usd;
                $astrologer->reportRate_usd = $req->reportRate_usd;


                $astrologer->whatsappNo = $req->whatsappNo;
                $astrologer->aadharNo = $req->aadharNo;
                $astrologer->pancardNo = $req->pancardNo;
                $astrologer->ifscCode = $req->ifscCode;
                $astrologer->accountType = $req->accountType;
                $astrologer->bankBranch = $req->bankBranch;
                $astrologer->bankName = $req->bankName;
                $astrologer->accountNumber = $req->accountNumber;
                $astrologer->accountHolderName = $req->accountHolderName;
                $astrologer->upi = $req->upi;
                if ($req->has('astrologer_type')) {
                    $typeData = $req->input('astrologer_type');
                    if (is_string($typeData)) {
                        $decoded = json_decode($typeData, true);
                        if (is_array($decoded)) {
                            $typeData = $decoded;
                        } else {
                            $astrologer->astrologer_type = $typeData; // Fallback for simple comma separated
                        }
                    }
                    if (is_array($typeData)) {
                        if (count($typeData) > 0 && is_array($typeData[0]) && array_key_exists('id', $typeData[0])) {
                            $astrologer->astrologer_type = implode(',', array_column($typeData, 'id'));
                        } else {
                            $astrologer->astrologer_type = implode(',', $typeData);
                        }
                    }
                }

                $documents = AstrologerDocument::query()->get();
                $documentMap = $req->documentMap ?? [];
                if (is_string($documentMap)) {
                    $documentMap = json_decode($documentMap, true) ?? [];
                }
                if (!is_array($documentMap)) {
                    $documentMap = [];
                }

                foreach ($documents as $document) {
                    $columnName = $this->documentColumnName($document->name);

                    $docImage = null;
                    $docIsBinary = false;
                    foreach ([$columnName, ...($columnName === 'aadhar_card_front_page' ? ['aadhar_card', 'aadhar_card_front', 'aadharCardFront', 'aadharCardFrontPage', 'aadhaar_card_front'] : []), ...($columnName === 'aadhar_card_back_page' ? ['aadhar_card_back', 'aadharCardBack', 'aadhar_card_back_page', 'aadharCardBackPage', 'aadhaar_card_back'] : []), ...($columnName === 'certificate_test' ? ['certificate', 'certificateTest'] : [])] as $fileKey) {
                        if ($req->hasFile($fileKey)) {
                            $docImage = file_get_contents($req->file($fileKey)->getRealPath());
                            $docIsBinary = true;
                            break;
                        }
                    }

                    if ($docImage === null) {
                        $docImage = $this->documentInput($documentMap, $columnName);
                    }

                    if ($docImage !== null) {
                        if (!Schema::hasColumn('astrologers', $columnName)) {
                            Schema::table('astrologers', function (Blueprint $table) use ($columnName) {
                                $table->string($columnName)->nullable();
                            });
                        }

                        if ($docImage) {
                            $time = now()->timestamp;
                            $imageName = $columnName . '_' . $req->id . '_' . $time . '.png';

                            try {
                                $binary = $docIsBinary ? $docImage : $this->documentBinary($docImage);
                                if ($binary === null) {
                                    continue;
                                }
                                $docPath = \App\Helpers\StorageHelper::uploadToActiveStorage(
                                    $binary,
                                    $imageName,
                                    'documents'
                                );
                                $astrologer->$columnName = $docPath;
                                if ($columnName === 'aadhar_card_front_page') {
                                    $astrologer->aadhar_card = $docPath;
                                    $astrologer->aadhar_card_front = $docPath;
                                } elseif ($columnName === 'aadhar_card_back_page') {
                                    $astrologer->aadhar_card_back = $docPath;
                                }
                            } catch (Exception $ex) {
                                return response()->json(['error' => $ex->getMessage()], 400);
                            }
                        }
                    }
                }



                $astrologer->update();
                if ($req->userDeviceDetails) {
                    // Previously the device row was looked up by primary key using the user id (wrong row).
                    // Register against the authenticated astrologer only.
                    $authUser = $req->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
                    if ($authUser && (int) $authUser->id === (int) $astrologer->userId) {
                        $deviceDetails = is_array($req->userDeviceDetails) ? $req->userDeviceDetails : $req->only([
                            'appId', 'deviceId', 'fcmToken', 'deviceLocation', 'deviceManufacturer', 'deviceModel', 'appVersion', 'subscription_id',
                        ]);
                        \App\Services\DeviceTokenService::register($authUser->id, $deviceDetails);
                    } else {
                        Log::warning('updateAstrologer: device details ignored, authenticated user does not own this astrologer', [
                            'authUserId' => $authUser->id ?? null,
                            'astrologerId' => $astrologer->id,
                        ]);
                    }
                }
                $availabilityInput = $req->astrologerAvailability ?? $req->availability ?? $req->weeklySchedule;
                if ($availabilityInput) {
                    $savedSchedule = AstrologerAvailability::syncSchedule($astrologer->id, $availabilityInput, $astrologer->userId ?: $astrologer->id);
                    $astrologer->astrologerAvailability = $savedSchedule;
                } elseif ($req->boolean('apply_default_schedule') || $req->boolean('apply_default')) {
                    $savedSchedule = AstrologerAvailability::syncSchedule($astrologer->id, null, $astrologer->userId ?: $astrologer->id, true);
                    $astrologer->astrologerAvailability = $savedSchedule;
                } else {
                    $astrologer->astrologerAvailability = AstrologerAvailability::getWeekSchedule($astrologer->id);
                }

                $astrologer->allSkill = $astrologer->allSkill ? array_map('intval', explode(',', $astrologer->allSkill)) : [];
                $astrologer->primarySkill = $astrologer->primarySkill ? array_map('intval', explode(',', $astrologer->primarySkill)) : [];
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
                $astrologerTypeIdsUpdate = $astrologer->astrologer_type ? array_map('intval', explode(',', $astrologer->astrologer_type)) : [];
                $astrologerTypeListUpdate = DB::table('astrologer_types')->whereIn('id', $astrologerTypeIdsUpdate)->select('name', 'id')->get();
                $astrologer->astrologer_type = $astrologerTypeListUpdate;

                // Save Services (Puja, Consultation, Reiki) if provided
                if ($req->has('services_json')) {
                    $servicesPayload = is_string($req->services_json) ? json_decode($req->services_json, true) : $req->services_json;
                    if (is_array($servicesPayload)) {
                        // Delete existing first
                        \App\Models\AstrologerPuja::where('astrologer_id', $astrologer->id)->delete();
                        \App\Models\AstrologerConsultationService::where('astrologer_id', $astrologer->id)->delete();
                        \App\Models\AstrologerReikiService::where('astrologer_id', $astrologer->id)->delete();

                        // Save Pujas
                        if (!empty($servicesPayload['pujas'])) {
                            foreach ($servicesPayload['pujas'] as $p) {
                                \App\Models\AstrologerPuja::create([
                                    'astrologer_id' => $astrologer->id,
                                    'puja_id' => $p['puja_id'],
                                    'price' => $p['price'],
                                    'duration' => $p['duration'] ?? null,
                                    'duration_unit' => $p['duration_unit'] ?? 'minutes',
                                    'is_active' => true,
                                ]);
                            }
                        }

                        // Save Consultations
                        if (!empty($servicesPayload['consultations'])) {
                            foreach ($servicesPayload['consultations'] as $c) {
                                \App\Models\AstrologerConsultationService::create([
                                    'astrologer_id' => $astrologer->id,
                                    'consultation_service_id' => $c['consultation_service_id'],
                                    'price' => $c['price'],
                                    'duration' => $c['duration'] ?? null,
                                    'duration_unit' => $c['duration_unit'] ?? 'minutes',
                                    'is_active' => true,
                                ]);
                            }
                        }

                        // Save Reiki
                        if (!empty($servicesPayload['reiki'])) {
                            foreach ($servicesPayload['reiki'] as $r) {
                                \App\Models\AstrologerReikiService::create([
                                    'astrologer_id' => $astrologer->id,
                                    'reiki_service_id' => $r['reiki_service_id'],
                                    'price' => $r['price'],
                                    'duration' => $r['duration'] ?? null,
                                    'duration_unit' => $r['duration_unit'] ?? 'minutes',
                                    'is_active' => true,
                                ]);
                            }
                        }
                    }
                }

                $astrologer->documentMap = $this->buildDocumentMap($astrologer);
                foreach (['aadhar_card', 'aadhar_card_front_page', 'aadhar_card_back_page', 'aadhar_card_front', 'aadhar_card_back'] as $field) {
                    if (!empty($astrologer->$field)) {
                        $astrologer->$field = $this->documentUrl($astrologer->$field);
                    }
                }

                    return ['astrologer' => $astrologer];
                });
            });

            if (!empty($txOutcome['conflict'])) {
                return response()->json([
                    'error' => ['contactNo' => $txOutcome['conflict']],
                    'status' => 400,
                ], 400);
            }

            if (!empty($txOutcome['astrologer'])) {
                $astrologer = $txOutcome['astrologer'];
                return response()->json([
                    'message' => 'Astrologer update sucessfully',
                    'success' => true,
                    'recordList' => $astrologer,
                    'status' => 200,
                ], 200);
            } else {
                return response()->json([
                    'message' => 'Astrologer is not found',
                    'status' => 404,
                ], 404);
            }
        } catch (\Exception $e) {
            Log::error('Astrologer profile update failed', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Delete astrologer
    public function deleteAstrologer(Request $req)
    {
        try {
            $authUser = Auth::guard('api')->user();
            if (!$authUser) {
                return response()->json([
                    'message' => 'Unauthorized',
                    'status' => 401,
                ], 401);
            }

            $astrologer = Astrologer::where('userId', (int) $authUser->id)
                ->where('isDelete', 0)
                ->whereNull('deleted_at')
                ->first();

            if (!$astrologer) {
                return response()->json([
                    'message' => 'Astrologer is not found',
                    'status' => 404,
                ], 404);
            }

            $result = app(\App\Services\AccountDeletionService::class)
                ->deleteAstrologer((int) $astrologer->id, (int) $authUser->id, $req->bearerToken(), false);

            if (empty($result['success'])) {
                return response()->json([
                    'message' => $result['message'] ?? 'Astrologer is not found',
                    'status' => $result['status'] ?? 404,
                ], $result['status'] ?? 404);
            }

            return response()->json([
                'message' => 'Astrologer delete Sucessfully',
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Verify astrologer
    public function verifyAstrologer(Request $req, $id)
    {
        try {
            $astrologer = Astrologer::find($id);
            if ($astrologer) {
                $astrologer->isVerified = !$astrologer->isVerified;
                $astrologer->update();
                return response()->json([
                    'message' => 'Astrologer is verify',
                    'recordList' => $astrologer,
                    'status' => 200,
                ], 200);
            } else {
                return response()->json([
                    'message' => 'Astrologer is not verify',
                    'status' => 404,
                ], 404);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Get the master data of astrologer
    public function masterAstrologer()
    {
        try {
            $skill = Skill::query();
            $skill->where('isActive', '=', true);
            $skill->where('isDelete', '=', false);
            
            $appLanguageStr = \Illuminate\Support\Facades\DB::table('systemflag')->where('name', 'Language')->value('value');
            $appLanguageIds = $appLanguageStr ? explode(',', $appLanguageStr) : [];
            $language = Language::query();
            if (!empty($appLanguageIds)) {
                $language->whereIn('id', $appLanguageIds);
            }
            
            $mainSourceBusiness = MainSourceOfBusiness::query();
            $highestQualification = HighestQualification::query();
            $qualifications = DegreeOrDiploma::query();
            $jobs = FulltimeJob::query();
            $countryTravel = TravelCountry::query();
            $astrologerCategory = AstrologerCategory::query();
            $astrologerCategory->where('isActive', '=', true);
            $astrologerCategory->where('isDelete', '=', false);
            
            $astrologerType = \App\Models\AstrologerType::query()->where('isActive', 1)->get();
            
            return response()->json([
                'skill' => $skill->get(),
                'language' => $language->get(),
                'mainSourceBusiness' => $mainSourceBusiness->get(),
                'highestQualification' => $highestQualification->get(),
                'qualifications' => $qualifications->get(),
                'jobs' => $jobs->get(),
                'countryTravel' => $countryTravel->get(),
                'astrologerCategory' => $astrologerCategory->get(),
                'astrolgoerCategory' => $astrologerCategory->get(),
                'astrologer_type' => $astrologerType,
                'astrologerType' => $astrologerType,
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getCounsellor(Request $req)
    {
        try {
            $skillId = DB::table('skills')
                ->where('name', '=', 'Psychologist')
                ->get();
            $id = $skillId[0]->id;
            $counsellor = DB::table('astrologers')
                ->where(function ($q) use ($id, $skillId) {
                    $q->whereRaw("find_in_set($id,allSkill)")
                      ->orWhere('primarySkill', '=', $skillId[0]->id);
                })
                ->where('isActive', '=', true)
                ->where('isDelete', '=', false)
                ->where('isVerified', '=', true);
            Astrologer::applyExcludeTestProfiles($counsellor);

            if ($req->startIndex >= 0 && $req->fetchRecord) {
                $counsellor->skip($req->startIndex);
                $counsellor->take($req->fetchRecord);
            }
            $customerIdForFree = $req->userId ? (int) $req->userId : (Auth::guard('api')->check() ? (int) Auth::guard('api')->id() : null);
            $usedFreeMap = \App\Services\ChatFreeTrialService::usedAstrologerMapForCustomer($customerIdForFree);
            $counsellor = $counsellor->get();
            if ($counsellor && count($counsellor) > 0) {
                foreach ($counsellor as $coun) {
                    $astrologerCategory = array_map('intval', explode(',', $coun->astrologerCategoryId));
                    $allSkill = array_map('intval', explode(',', $coun->allSkill));
                    $primarySkill = array_map('intval', explode(',', $coun->primarySkill));
                    $languages = array_map('intval', explode(',', $coun->languageKnown));
                    $allSkill = DB::table('skills')
                        ->whereIn('id', $allSkill)
                        ->select('name')
                        ->get();
                    $skill = $allSkill->pluck('name')->all();
                    $primarySkill = DB::table('skills')
                        ->whereIn('id', $primarySkill)
                        ->select('name')
                        ->get();
                    $primary = $primarySkill->pluck('name')->all();
                    $astrologerCategory = DB::table('astrologer_categories')
                        ->whereIn('id', $astrologerCategory)
                        ->select('name')
                        ->get();
                    $astrologerCategories = $astrologerCategory->pluck('name')->all();
                    $languageKnown = DB::table('languages')
                        ->whereIn('id', $languages)
                        ->select('languageName')
                        ->get();
                    $languageKnowns = $languageKnown->pluck('languageName')->all();

                    $coun->languageKnown = implode(",", $languageKnowns);
                    $coun->astrologerCategory = implode(",", $astrologerCategories);
                    $coun->allSkill = implode(",", $skill);
                    $coun->primarySkill = implode(",", $primary);
                    $coun->isFreeAvailable = \App\Services\ChatFreeTrialService::isFreeAvailableForAstrologer($customerIdForFree, (int) $coun->id, $usedFreeMap);
                }
            }
            $counsellorCountQuery = DB::table('astrologers')
                ->where(function ($q) use ($id, $skillId) {
                    $q->whereRaw("find_in_set($id,allSkill)")
                      ->orWhere('primarySkill', '=', $skillId[0]->id);
                })
                ->where('isActive', '=', true)
                ->where('isDelete', '=', false)
                ->where('isVerified', '=', true);
            $counsellorCount = Astrologer::applyExcludeTestProfiles($counsellorCountQuery)->count();

            return response()->json([
                'recordList' => $counsellor,
                'status' => 200,
                'totalRecords' => $counsellorCount,

            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function checkContactNoExist(Request $req)
    {
        try {
            $data = $req->only(
                'contactNo'
            );
            $validator = Validator::make($data, [
                'contactNo' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }
            $id = DB::table('astrologers')
                ->where('contactNo', '=', $req->contactNo)
                ->where('isDelete', 0)
                ->whereNull('deleted_at')
                ->select('astrologers.id', 'astrologers.isVerified')
                ->get();


            if ($id && count($id) > 0) {
                if (!$id[0]->isVerified) {
                    return response()->json([
                        'message' => 'Your Account is not verified from admin',
                        'status' => 400,
                    ], 400);
                } else {
                    return response()->json([
                        'status' => 400,
                        'message' => 'Contact Number is Already Register',
                    ], 400);
                }
            } else {
                return response()->json([
                    'status' => 200,
                    'message' => 'Contact Number is Not Register',
                ], 200);
            }

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    #-------------For USer----------------------------------
    /*
    public function checkContactNoExistForUser(Request $req)
    {
        try {
            $data = $req->only(
                'contactNo'
            );
            $validator = Validator::make($data, [
                'contactNo' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }


         $userdata = DB::table('astrologers')
            ->where('contactNo', '=', $req->contactNo)
            ->select('astrologers.*')
            ->get();

            if($userdata && count($userdata) > 0){
                return response()->json([
                    'message' => 'This Mobile number is already register in astrologer',
                    'status' => 400,
                ], 400);
            }else {
                return response()->json([
                    'status' => 200,
                    'message' => 'Contact Number is Not Register in Astrologer',
                ], 200);
            }

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }
    */

    public function checkContactNoExistForUser(Request $req)
    {
        try {
            $data = $req->only('contactNo', 'fromApp', 'type', 'email', 'countryCode');

            $validator = Validator::make($data, [
                'fromApp' => 'required|string',
                'type' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }

            if (empty($req->contactNo) && empty($req->email)) {
                return response()->json([
                    'message' => "Please enter your Email or Contact Number",
                    'status' => 400,
                ], 400);
            }

            $fromApp = strtolower($req->fromApp ?? 'user');
            $type = strtolower($req->type ?? 'login');

            // 🔹 Check for astrologer registration (customers may share the same mobile number)
            if ($fromApp === 'astrologer' && $type === 'register') {

                if (!empty($req->contactNo)) {
                    if (\App\Support\PhoneAccountLookup::astrologerContactExists((string) $req->contactNo)) {
                        return $this->signupError(400, 'MOBILE_ALREADY_REGISTERED', 'This Mobile number is already registered');
                    }
                }

                if (!empty($req->email)) {
                    $existsUser = DB::table('users')->where('email', $req->email)->whereNull('deleted_at')->exists();
                    $existsAstro = DB::table('astrologers')->where('email', $req->email)->whereNull('deleted_at')->exists();

                    if ($existsUser || $existsAstro) {
                        return $this->signupError(400, 'EMAIL_ALREADY_REGISTERED', 'This email is already registered');
                    }
                }
            }

            // 🔹 Check for astrologer login
            if ($fromApp === 'astrologer' && $type === 'login') {
                $rawContact = trim((string) $req->contactNo);
                $normalizedContact = \App\Support\PhoneNumberNormalizer::normalizeForLookup($rawContact);
                $candidates = $normalizedContact !== ''
                    ? array_values(array_unique(array_filter([
                        $rawContact,
                        $normalizedContact,
                        '+91' . $normalizedContact,
                        '91' . $normalizedContact,
                        '0' . $normalizedContact,
                    ])))
                    : [$rawContact];

                $astro = DB::table('astrologers')
                    ->whereIn('contactNo', $candidates)
                    ->where('isDelete', 0)
                    ->whereNull('deleted_at')
                    ->first();

                if (!$astro) {
                    return response()->json([
                        'message' => 'This Mobile number is not registered',
                        'status' => 400,
                    ], 400);
                }

                if (isset($astro->isVerified) && $astro->isVerified != 1) {
                    return response()->json([
                        'message' => 'Your Account is not verified by admin',
                        'status' => 400,
                    ], 400);
                }
            }

            // 🔹 Generate OTP (predefined test OTP for fixed test number; random otherwise)
            $otpPurposeHint = ($fromApp === 'astrologer')
                ? ($type === 'register' ? 'astrologer_register' : 'astrologer_login')
                : (!empty($req->fromWeb) ? ($type === 'register' ? 'web_signup' : 'web_login') : 'customer_login');
            $otp = \App\Services\OtpService::generate($req->contactNo ?? null, $otpPurposeHint);

            if (!empty($req->contactNo)) {
                // Purpose binds the OTP to the flow it was requested for.
                if ($fromApp === 'astrologer') {
                    $otpPurpose = $type === 'register' ? 'astrologer_register' : 'astrologer_login';
                } elseif (!empty($req->fromWeb)) {
                    $otpPurpose = $type === 'register' ? 'web_signup' : 'web_login';
                } else {
                    $otpPurpose = 'customer_login';
                }

                // SMS OTP is delivered by an India-only route (Fast2SMS DLT).
                $cc = preg_replace('/\D/', '', (string) ($req->countryCode ?? '91'));
                if ($cc !== '' && $cc !== '91') {
                    return $this->signupError(400, 'OTP_SMS_UNSUPPORTED_COUNTRY', 'OTP by SMS is available for Indian mobile numbers only.');
                }

                if ($limitMessage = \App\Services\OtpService::hitSendLimit($req->contactNo)) {
                    return $this->signupError(429, 'OTP_SEND_LIMIT', $limitMessage);
                }

                $sms = \App\Services\OtpService::sendSms($req->contactNo, $otp);
                if ($otpFailure = $this->otpSendFailure($sms)) {
                    return $otpFailure;
                }

                // Server-side record (HMAC only, purpose-bound).
                \App\Services\OtpService::record($req->contactNo, $otp, $otpPurpose);
            }

            // 🔹 Success responses
            if (!empty($req->email)) {
                return response()->json([
                    'status' => 201,
                    'message' => 'Email address is Not Registered',
                ], 200);
            }

            $payload = [
                'status' => 200,
                'message' => 'Contact Number is Not Registered',
                'mobile' => $req->contactNo,
            ];
            if (config('otp.return_in_response', true)) {
                // Phase 2A compatibility only (Astrologer app compares on device); removed in Phase 2C.
                $payload['otp'] = !empty($req->fromWeb) ? base64_encode($otp) : $otp;
            }
            return response()->json($payload, 200);

        } catch (\Exception $e) {
            return $this->signupServerError($e, 'OTP request failed', ['error' => true]);
        }
    }


    public function getAstrologerById(Request $req)
    {
        // try {
        $data = $req->only('astrologerId');
        $validator = Validator::make($data, [
            'astrologerId' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->messages(),
                'status' => 400,
            ], 400);
        }

        $astrologer = Astrologer::where('id', '=', $req->astrologerId)->orWhere('userId', '=', $req->astrologerId)->get();
        if (count($astrologer) == 0) {
            return response()->json([
                "message" => "No Astrologer Found",
                'status' => 400,
            ], 400);
        }

        $course = CourseOrder::where('astrologerId', '=', $req->astrologerId)
            ->join('courses', 'courses.id', 'course_orders.course_id')
            ->where('course_completion_status', 'completed')
            ->select('courses.course_badge')
            ->get();

        $customerIdForFree = $req->userId ? (int) $req->userId : (Auth::guard('api')->check() ? (int) Auth::guard('api')->id() : null);
        $usedFreeMap = \App\Services\ChatFreeTrialService::usedAstrologerMapForCustomer($customerIdForFree);

        $block = DB::table('blockastrologer')
            ->where('userId', '=', $req->userId)
            ->where('astrologerId', '=', $req->astrologerId)
            ->get();

        foreach ($astrologer as $astro) {
            $astro->isFreeAvailable = \App\Services\ChatFreeTrialService::isFreeAvailableForAstrologer($customerIdForFree, (int) $astro->id, $usedFreeMap);
        }

        if ($astrologer) {
            $astrologer[0]->allSkill = !empty($astrologer[0]->allSkill) ? array_map('intval', explode(',', (string) $astrologer[0]->allSkill)) : [];
            $astrologer[0]->primarySkill = !empty($astrologer[0]->primarySkill) ? array_map('intval', explode(',', (string) $astrologer[0]->primarySkill)) : [];
            $astrologer[0]->languageKnown = !empty($astrologer[0]->languageKnown) ? array_map('intval', explode(',', (string) $astrologer[0]->languageKnown)) : [];
            $astrologer[0]->astrologerCategoryId = !empty($astrologer[0]->astrologerCategoryId) ? array_map('intval', explode(',', (string) $astrologer[0]->astrologerCategoryId)) : [];
            $astrologerTypeIds = !empty($astrologer[0]->astrologer_type) ? array_map('intval', explode(',', (string) $astrologer[0]->astrologer_type)) : [];

            $allSkill = DB::table('skills')->whereIn('id', $astrologer[0]->allSkill)->select('name', 'id')->get();
            $primarySkill = DB::table('skills')->whereIn('id', $astrologer[0]->primarySkill)->select('name', 'id')->get();
            $languageKnown = DB::table('languages')->whereIn('id', $astrologer[0]->languageKnown)->select('languageName', 'id')->get();
            $category = DB::table('astrologer_categories')->whereIn('id', $astrologer[0]->astrologerCategoryId)->select('name', 'id')->get();
            $astrologerTypeData = DB::table('astrologer_types')->whereIn('id', $astrologerTypeIds)->select('name', 'id')->get();
            $astrologerTypeNames = $astrologerTypeData->pluck('name')->all();

            $astrologer[0]->isBlock = ($block && count($block) > 0);
            $astrologer[0]->allSkill = $allSkill;
            $astrologer[0]->primarySkill = $primarySkill;
            $astrologer[0]->languageKnown = $languageKnown;
            $astrologer[0]->courseBadges = $course;
            $astrologer[0]->astrologerCategoryId = $category;
            $astrologer[0]->astrologer_type = $astrologerTypeData;

            $astrologer[0]->astrologerAvailability = AstrologerAvailability::getWeekSchedule($astrologer[0]->id);

            // Load Services
            $savedPujas = \App\Models\AstrologerPuja::with('puja')
                ->where('astrologer_id', $astrologer[0]->id)->where('is_active', true)->get();
            $savedConsultations = \App\Models\AstrologerConsultationService::with('consultationType')
                ->where('astrologer_id', $astrologer[0]->id)->where('is_active', true)->get();
            $savedReikiServices = \App\Models\AstrologerReikiService::with('reikiService')
                ->where('astrologer_id', $astrologer[0]->id)->where('is_active', true)->get();

            $astrologer[0]->services = [
                'pujas' => $savedPujas,
                'consultations' => $savedConsultations,
                'reiki' => $savedReikiServices,
            ];

            $chatHistory = ChatRequest::join('users', 'users.id', '=', 'chatrequest.userId')
                ->join('astrologers as astr', 'astr.id', '=', 'chatrequest.astrologerId')
                ->select(
                    'chatrequest.*',
                    'users.name',
                    'users.contactNo',
                    'users.profile',
                    'astr.name as astrologerName',
                    'astr.charge',
                    DB::raw("CONVERT_TZ(chatrequest.created_at, '+00:00', '+00:00') as created_at")
                )
                ->where('chatrequest.astrologerId', '=', $req->astrologerId)
                ->where('chatrequest.chatStatus', '=', "Completed")
                ->orderBy('chatrequest.id', 'DESC')
                ->get();
            $this->enrichChatHistoryDisplayFields($chatHistory);

            $callHistory = CallRequest::join('users as us', 'us.id', '=', 'callrequest.userId')
                ->join('astrologers as ae', 'ae.id', '=', 'callrequest.astrologerId')
                ->select(
                    'callrequest.*',
                    'us.name',
                    'us.contactNo',
                    'us.profile',
                    'ae.name as astrologerName',
                    'ae.charge',
                    // DB::raw("CONVERT_TZ(callrequest.created_at, '+00:00', '+01:30') as created_at")
                )
                ->where('callrequest.astrologerId', '=', $req->astrologerId)
                ->where('callrequest.callStatus', '=', "Completed")
                ->orderBy('callrequest.id', 'DESC')
                ->get();
            $this->enrichCallHistoryDisplayFields($callHistory);

            $wallet = WalletTransaction::leftjoin('order_request', 'order_request.id', '=', 'wallettransaction.orderId')
                ->leftjoin('users', 'users.id', '=', 'order_request.userId')
                ->leftJoin('callrequest', 'callrequest.id', '=', 'wallettransaction.callId')
                ->leftJoin('users as call_customer', 'call_customer.id', '=', 'callrequest.userId')
                ->leftJoin('users as user_wallet', 'user_wallet.id', '=', 'wallettransaction.createdBy')
                ->select(
                    'wallettransaction.*',
                    'users.name',
                    'users.name as linkedOrderUserName',
                    'order_request.totalMin',
                    'order_request.totalMin as linkedOrderTotalMin',
                    'order_request.orderStatus as linkedOrderStatus',
                    'call_customer.name as linkedCallUserName',
                    'user_wallet.name as createdByUserName',
                    'user_wallet.name as productRefName',
                    DB::raw("CONVERT_TZ(wallettransaction.created_at, '+00:00', '+00:00') as created_at")
                )
                ->where('wallettransaction.userId', '=', $astrologer[0]->userId)
                ->orderBy('wallettransaction.id', 'DESC')
                ->get();

            WalletController::enrichWalletTransactionMetadata($wallet);
            $wallet = WalletController::groupAstrologerWalletTransactions($wallet);

            $review = \App\Services\ReviewService::scopeVisible(DB::table('user_reviews as ur'), 'ur')
                ->leftJoin('users as us', 'us.id', '=', 'ur.userId')
                ->where('ur.astrologerId', '=', $req->astrologerId)
                ->select(
                    'ur.*',
                    'us.profile',
                    DB::raw('IFNULL(us.name, ur.user_name) as userName')
                )
                ->orderBy('ur.id', 'DESC')
                ->get();
            \App\Services\ReviewService::forPublicList($review);

            $reports = UserReport::join('users as u', 'u.id', '=', 'user_reports.userId')
                ->join('report_types', 'report_types.id', '=', 'user_reports.reportType')
                ->where('astrologerId', '=', $req->astrologerId)
                ->select('user_reports.*', 'u.name', 'u.profile', 'u.contactNo', 'report_types.reportImage', 'report_types.title as reportType')
                ->orderBy('user_reports.id', 'DESC')
                ->get();

            $callMin = DB::table('callrequest')->where('astrologerId', '=', $req->astrologerId)->sum('totalMin');
            $chatMin = DB::table('chatrequest')->where('astrologerId', '=', $req->astrologerId)->sum('totalMin');

            $payment = DB::table('payment')
                ->join('astrologers', 'astrologers.userId', 'payment.userId')
                ->where('astrologers.id', $req->astrologerId)
                ->select('payment.*')
                ->orderBy('payment.id', 'DESC')
                ->get();

            $realAstroId = $astrologer[0]->id;
            $pujalist = PujaOrder::leftjoin('astrologers', 'astrologers.id', 'puja_orders.astrologer_id')
                ->leftjoin('puja_package', 'puja_package.id', 'puja_orders.package_id')
                ->leftjoin('pujas', 'pujas.id', 'puja_orders.puja_id')
                ->leftjoin('users', 'users.id', 'puja_orders.user_id')
                ->where(function ($q) use ($realAstroId, $astrologer) {
                    $q->where('puja_orders.astrologer_id', $realAstroId);
                    if (!empty($astrologer[0]->userId)) {
                        $q->orWhere('puja_orders.astrologer_id', $astrologer[0]->userId);
                    }
                })
                ->select(
                    'puja_orders.*',
                    DB::raw("COALESCE(puja_orders.gotra, users.gotra) as gotra"),
                    'puja_package.description',
                    'pujas.puja_images',
                    'puja_package.title',
                    'users.name as userName',
                    'users.profile as userProfile',
                    'users.contactNo as userContactNo'
                )
                ->orderBy('puja_orders.id', 'DESC')
                ->get();

            $pujalist = $pujalist->map(function ($item) {
                $item->puja_images = json_decode($item->puja_images, true);
                $item->package = [
                    'title' => $item->title,
                    'description' => $item->description
                ];
                unset($item->description, $item->title);

                $lifecycleStatus = $item->status ?? $item->puja_order_status ?? 'placed';
                if ($lifecycleStatus === 'placed' && !empty($item->astrologer_id) && ($item->pandit_acceptance ?? 'pending') === 'pending') {
                    $lifecycleStatus = 'assigned_to_pandit';
                    $item->status = 'assigned_to_pandit';
                }
                $item->lifecycle_status = $lifecycleStatus;

                $status = 'Not Started';
                $now = \Carbon\Carbon::now();
                $hasSchedule = !empty($item->puja_start_datetime) && !empty($item->puja_end_datetime);
                $start = $hasSchedule ? \Carbon\Carbon::parse($item->puja_start_datetime) : null;
                $end = $hasSchedule ? \Carbon\Carbon::parse($item->puja_end_datetime)->addHours(2) : null;

                if ($lifecycleStatus === 'completed') {
                    $status = 'Completed';
                } elseif ($lifecycleStatus === 'in_progress' || ($hasSchedule && $now >= $start && $now <= $end)) {
                    $status = 'In Progress';
                } elseif ($lifecycleStatus === 'cancelled') {
                    $status = 'Cancelled';
                } elseif ($hasSchedule && $now > $end) {
                    $status = 'Completed';
                }
                $item->progress_status = $status;

                $pujaOrder = PujaOrder::find($item->id);
                $item->pujaLink = $pujaOrder ? $pujaOrder->Pujabroadcast($item->astrologer_id, false) : null;
                $item->broadcast_url = $item->pujaLink;
                return $item;
            });

            // ⭐ Image Path Conversion Section ⭐
            $convertToAsset = function ($value) {
                if (empty($value))
                    return null;
                if (Str::startsWith($value, ['http://', 'https://'])) {
                    return $value;
                }
                return asset($value);
            };

            // Convert astrologer image fields
            $this->applyDocumentAccess($astrologer[0], $req);
            $fieldsToConvert = ['profileImage', 'profile', 'astro_video'];
            foreach ($fieldsToConvert as $field) {
                if (isset($astrologer[0]->$field)) {
                    $astrologer[0]->$field = $convertToAsset($astrologer[0]->$field);
                }
            }

            if (isset($astrologer[0]->other_images)) {
                $rawOther = $astrologer[0]->other_images;
                if (is_string($rawOther)) {
                    $rawOther = json_decode($rawOther, true) ?? [];
                }
                if (is_array($rawOther)) {
                    $astrologer[0]->other_images = array_values(array_filter(array_map(function ($item) use ($convertToAsset) {
                        if (empty($item)) return null;
                        if (is_string($item)) {
                            $ext = strtolower(pathinfo(parse_url($item, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                            return [
                                'url' => $convertToAsset($item),
                                'path' => $item,
                                'type' => in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']) ? 'video' : 'image'
                            ];
                        }
                        if (is_array($item)) {
                            $path = $item['path'] ?? ($item['url'] ?? '');
                            $ext = strtolower(pathinfo(parse_url($path, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                            return [
                                'url' => $convertToAsset($item['url'] ?? $path),
                                'path' => $path,
                                'type' => $item['type'] ?? (in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']) ? 'video' : 'image')
                            ];
                        }
                        return null;
                    }, $rawOther)));
                }
            }

            // Convert nested image arrays in puja_orders
            foreach ($pujalist as $puja) {
                if (!empty($puja->puja_images) && is_array($puja->puja_images)) {
                    $puja->puja_images = array_map($convertToAsset, $puja->puja_images);
                }
            }

            // Convert report-related files
            foreach ($reports as $r) {
                $r->reportFile = $convertToAsset($r->reportFile ?? '');
                $r->reportImage = $convertToAsset($r->reportImage ?? '');
            }

            // Also convert user profile images inside review/chat/call
            foreach ($review as $rv) {
                $rv->profile = $convertToAsset($rv->profile ?? '');
            }
            foreach ($chatHistory as $ch) {
                $ch->profile = $convertToAsset($ch->profile ?? '');
            }
            foreach ($callHistory as $cl) {
                $cl->profile = $convertToAsset($cl->profile ?? '');
            }

            // Rating calculation remains unchanged
            $one = $two = $three = $four = $five = 0;
            foreach ($review as $r) {
                ${['one', 'two', 'three', 'four', 'five'][$r->rating - 1]}++;
            }
            $total = count($review);
            $rating = [
                'oneStarRating' => $total ? $one * 100 / $total : 0,
                'twoStarRating' => $total ? $two * 100 / $total : 0,
                'threeStarRating' => $total ? $three * 100 / $total : 0,
                'fourStarRating' => $total ? $four * 100 / $total : 0,
                'fiveStarRating' => $total ? $five * 100 / $total : 0,
            ];
            $avg = $total ? ($one + 2 * $two + 3 * $three + 4 * $four + 5 * $five) / $total : 0;

            $summary = WalletController::computeAstrologerSummary((int) $astrologer[0]->id, (int) $astrologer[0]->userId);
            $userWalletAmount = $summary['walletAmount'];

            $call_method = getCallMethod();
            $astrologer[0]->chatHistory = $chatHistory;
            $astrologer[0]->callHistory = $callHistory;
            $astrologer[0]->wallet = $wallet;
            $astrologer[0]->walletAmount = $userWalletAmount;
            $astrologer[0]->totalWalletAmount = $userWalletAmount;
            $astrologer[0]->totalEarning = $summary['totalEarning'];
            $astrologer[0]->pujaOrder = $pujalist;
            $astrologer[0]->payment = $payment;
            $astrologer[0]->review = $review;
            $astrologer[0]->report = $reports;
            $astrologer[0]->chatMin = $chatMin;
            $astrologer[0]->callMin = $callMin;
            $astrologer[0]->astrologerRating = $rating;
            $astrologer[0]->rating = $avg;
            $astrologer[0]->ratingcount = $total;
            $astrologer[0]->call_method = $call_method;

            return response()->json([
                "message" => "get Astrologer Profile",
                "recordList" => $astrologer,
                'status' => 200,
            ], 200);
        }

        // } catch (\Exception $e) {
        //     return response()->json([
        //         'error' => false,
        //         'message' => $e->getMessage(),
        //         'status' => 500,
        //     ], 500);
        // }
    }

    public function searchAstro(Request $req)
    {
        try {
            if ($req->filterKey == 'astromall') {
                $result = DB::table('astromall_products')
                    ->where('name', 'like', '%' . $req->searchString . '%');
                // ->get();
                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $result = $result->skip($req->startIndex);
                    $result = $result->take($req->fetchRecord);
                }
                $result = $result->get();
            } elseif ($req->filterKey == 'astrologer') {


                $boostCutoff = Carbon::now()->subHours(24);
                $astrologerQuery = Astrologer::query()
                    ->select('astrologers.*', DB::raw('
                    (CASE WHEN abp.astrologer_id IS NOT NULL THEN 1 ELSE 0 END) as is_boosted
                '))
                    ->leftJoin('astrologer_boosted_profiles as abp', function ($join) use ($boostCutoff) {
                        $join->on('astrologers.id', '=', 'abp.astrologer_id')
                            ->where('abp.boosted_datetime', '>=', $boostCutoff);
                    })
                    ->where([
                        ['astrologers.isActive', true],
                        ['astrologers.isVerified', true],
                        ['astrologers.isDelete', false]
                    ])->whereNotIn('astrologers.id', function ($query) use ($req) {
                        $query->select('astrologerId')
                            ->from('blockastrologer')
                            ->where('userId', '=', $req->userId);
                    })->excludeTestProfiles();

                // Search functionality
                if ($s = $req->input('searchString')) {
                    $astrologerQuery->where(function ($q) use ($s) {
                        $q->where('astrologers.name', 'LIKE', "%{$s}%")
                          ->orWhere('astrologers.displayName', 'LIKE', "%{$s}%");
                    });
                }

                // Apply sorting by boost status and random order
                $astrologerQuery->orderByRaw('
                CASE WHEN abp.astrologer_id IS NOT NULL THEN 1 ELSE 2 END
            ')->inRandomOrder();

                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $result = $astrologerQuery->skip($req->startIndex);
                    $result = $astrologerQuery->take($req->fetchRecord);
                }

                $result = $astrologerQuery->get();


                // $result = DB::table('astrologers')
                //     ->where('name', 'like', '%' . $req->searchString . '%');
                // // ->get();
                // if ($req->startIndex >= 0 && $req->fetchRecord) {
                //     $result = $result->skip($req->startIndex);
                //     $result = $result->take($req->fetchRecord);
                // }

                // $result = $result->get();

                if ($result && count($result) > 0) {
                    foreach ($result as $astro) {
                        // Retrieve user reviews for the current astrologer
                        $reviews = \App\Services\ReviewService::scopeVisible(DB::table('user_reviews'))
                            ->where('astrologerId', '=', $astro->id)
                            ->get();

                        if ($reviews && count($reviews) > 0) {
                            $avgRating = 0;
                            foreach ($reviews as $review) {
                                $avgRating += $review->rating;
                            }
                            $avgRating = $avgRating / count($reviews);


                            $astro->rating = $avgRating;
                        } else {
                            $astro->rating = 0;
                        }

                    }
                }
                $customerIdForFree = $req->userId ? (int) $req->userId : (Auth::guard('api')->check() ? (int) Auth::guard('api')->id() : null);
                $usedFreeMap = \App\Services\ChatFreeTrialService::usedAstrologerMapForCustomer($customerIdForFree);
                if ($result && count($result) > 0) {
                    for ($i = 0; $i < count($result); $i++) {
                        $astrologerCategory = array_map('intval', explode(',', $result[$i]->astrologerCategoryId));
                        $allSkill = array_map('intval', explode(',', $result[$i]->allSkill));
                        $primarySkill = array_map('intval', explode(',', $result[$i]->primarySkill));
                        $languages = array_map('intval', explode(',', $result[$i]->languageKnown));
                        $allSkill = DB::table('skills')
                            ->whereIn('id', $allSkill)
                            ->select('name')
                            ->get();
                        $skill = $allSkill->pluck('name')->all();
                        $primarySkill = DB::table('skills')
                            ->whereIn('id', $primarySkill)
                            ->select('name')
                            ->get();
                        $primarySkill = $primarySkill->pluck('name')->all();
                        $astrologerCategory = DB::table('astrologer_categories')
                            ->whereIn('id', $astrologerCategory)
                            ->select('name')
                            ->get();
                        $astrologerCategory = $astrologerCategory->pluck('name')->all();
                        $languageKnown = DB::table('languages')
                            ->whereIn('id', $languages)
                            ->select('languageName')
                            ->get();
                        $languageKnown = $languageKnown->pluck('languageName')->all();

                        $result[$i]->languageKnown = implode(",", $languageKnown);
                        $result[$i]->astrologerCategoryId = implode(",", $astrologerCategory);
                        $result[$i]->allSkill = implode(",", $skill);
                        $result[$i]->primarySkill = implode(",", $primarySkill);
                        $result[$i]->isFreeAvailable = \App\Services\ChatFreeTrialService::isFreeAvailableForAstrologer($customerIdForFree, (int) $result[$i]->id, $usedFreeMap);
                        $result[$i]->profileImage = $result[$i]->profileImage ? asset($result[$i]->profileImage) : null;
                        $displayName = !empty($result[$i]->displayName) ? $result[$i]->displayName : $result[$i]->name;
                        $result[$i]->displayName = $displayName;
                        $result[$i]->name = $displayName;
                    }
                }
            }

            return response()->json([
                'recordList' => $result,
                'status' => 200,
                'message' => 'Get Search AStro',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getAstrologerForCustomer(Request $req)
    {
        try {
            $data = $req->only('astrologerId');

            $validator = Validator::make($data, [
                'astrologerId' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }

            $astrologer = Astrologer::where('id', $req->astrologerId)->excludeTestProfiles()->get();

            // $course = CourseOrder::where('astrologerId', $req->astrologerId)
            //     ->join('courses', 'courses.id', 'course_orders.course_id')
            //     ->where('course_completion_status', 'completed')
            //     ->select('courses.course_badge')
            //     ->get();

            if ($astrologer && count($astrologer) > 0) {

                // ⭐ Image Path Conversion Function
                $convertToAsset = function ($value) {
                    if (empty($value))
                        return null;
                    if (Str::startsWith($value, ['http://', 'https://'])) {
                        return $value;
                    }
                    return asset($value);
                };

                // Convert astrologer image fields
                $this->applyDocumentAccess($astrologer[0], $req);
                $fieldsToConvert = ['profileImage', 'astro_video'];
                foreach ($fieldsToConvert as $field) {
                    if (isset($astrologer[0]->$field)) {
                        $astrologer[0]->$field = $convertToAsset($astrologer[0]->$field);
                    }
                }

                if (isset($astrologer[0]->other_images)) {
                    $rawOther = $astrologer[0]->other_images;
                    if (is_string($rawOther)) {
                        $rawOther = json_decode($rawOther, true) ?? [];
                    }
                    if (is_array($rawOther)) {
                        $astrologer[0]->other_images = array_values(array_filter(array_map(function ($item) use ($convertToAsset) {
                            if (empty($item)) return null;
                            if (is_string($item)) {
                                $ext = strtolower(pathinfo(parse_url($item, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                                return [
                                    'url' => $convertToAsset($item),
                                    'path' => $item,
                                    'type' => in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']) ? 'video' : 'image'
                                ];
                            }
                            if (is_array($item)) {
                                $path = $item['path'] ?? ($item['url'] ?? '');
                                $ext = strtolower(pathinfo(parse_url($path, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                                return [
                                    'url' => $convertToAsset($item['url'] ?? $path),
                                    'path' => $path,
                                    'type' => $item['type'] ?? (in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']) ? 'video' : 'image')
                                ];
                            }
                            return null;
                        }, $rawOther)));
                    }
                }

                // Skills, Languages, Categories
                $astrologerCategory = array_map('intval', explode(',', $astrologer[0]->astrologerCategoryId ?? ''));
                $allSkill = array_map('intval', explode(',', $astrologer[0]->allSkill ?? ''));
                $primary = array_map('intval', explode(',', $astrologer[0]->primarySkill ?? ''));
                $languages = array_map('intval', explode(',', $astrologer[0]->languageKnown ?? ''));
                $astrologerTypeIds = !empty($astrologer[0]->astrologer_type) ? array_map('intval', explode(',', $astrologer[0]->astrologer_type)) : [];

                $allSkill = DB::table('skills')->whereIn('id', $allSkill)->pluck('name')->all();
                $primarySkill = DB::table('skills')->whereIn('id', $primary)->pluck('name')->all();
                $astrologerCategory = DB::table('astrologer_categories')->whereIn('id', $astrologerCategory)->pluck('name')->all();
                $languageKnown = DB::table('languages')->whereIn('id', $languages)->pluck('languageName')->all();
                $astrologerTypeNames = DB::table('astrologer_types')->whereIn('id', $astrologerTypeIds)->pluck('name')->all();

                // Follow / Block check
                if ($req->userId) {
                    $astrologer[0]->isFollow = DB::table('astrologer_followers')
                        ->where('userId', $req->userId)
                        ->where('astrologerId', $req->astrologerId)
                        ->exists();

                    $astrologer[0]->isBlock = DB::table('blockastrologer')
                        ->where('userId', $req->userId)
                        ->where('astrologerId', $req->astrologerId)
                        ->exists();
                } else {
                    $astrologer[0]->isFollow = false;
                    $astrologer[0]->isBlock = false;
                }

                // Call / Chat mins
                $astrologer[0]->callMin = DB::table('callrequest')->where('astrologerId', $req->astrologerId)->sum('totalMin');
                $astrologer[0]->chatMin = DB::table('chatrequest')->where('astrologerId', $req->astrologerId)->sum('totalMin');

                // Followers
                $astrologer[0]->follower = DB::table('astrologer_followers')->where('astrologerId', $req->astrologerId)->count();

                // Reviews
                $ratingSummary = \App\Services\ReviewService::ratingSummary($req->astrologerId);
                $rating = $ratingSummary['histogram'];
                $avgRating = $ratingSummary['average'];

                // Free availability (per astrologer)
                $customerIdForFree = $req->userId ? (int) $req->userId : (Auth::guard('api')->check() ? (int) Auth::guard('api')->id() : null);
                $isFreeAvailable = \App\Services\ChatFreeTrialService::isFreeAvailableForAstrologer($customerIdForFree, (int) $astrologer[0]->id);

                // Similar consultants
                $consultants = DB::table('astrologers')
                    ->where('isActive', 1)
                    ->where('isVerified', 1)
                    ->where('isDelete', 0)
                    ->where('id', '!=', $req->astrologerId)
                    ->select('profileImage', 'name', 'charge', 'primarySkill', 'id')
                    ->orderBy('id', 'DESC')
                    ->get();

                $similiar = [];
                foreach ($consultants as $c) {
                    $consultantPrimarySkill = array_map('intval', explode(',', $c->primarySkill ?? ''));
                    if (!empty(array_intersect($primary, $consultantPrimarySkill))) {
                        $similiar[] = $c;
                    }
                    if (count($similiar) >= 3)
                        break;
                }

                $index = 0;
                while (count($similiar) < 3 && $index < count($consultants)) {
                    if (!in_array($consultants[$index]->id, array_map(fn($x) => $x->id, $similiar))) {
                        $similiar[] = $consultants[$index];
                    }
                    $index++;
                }

                // ⭐ Convert similiar consultants profileImage & names
                foreach ($similiar as $key => $c) {
                    if (isset($c->profileImage)) {
                        $similiar[$key]->profileImage = $convertToAsset($c->profileImage);
                    }
                    $simDisplayName = !empty($c->displayName) ? $c->displayName : $c->name;
                    $similiar[$key]->displayName = $simDisplayName;
                    $similiar[$key]->name = $simDisplayName;
                }

                // Assign processed fields
                $displayName = !empty($astrologer[0]->displayName) ? $astrologer[0]->displayName : $astrologer[0]->name;
                $astrologer[0]->displayName = $displayName;
                $astrologer[0]->name = $displayName;
                $astrologer[0]->languageKnown = implode(",", $languageKnown);
                $astrologer[0]->astrologerCategoryId = implode(",", $astrologerCategory);
                $astrologer[0]->allSkill = implode(",", $allSkill);
                $astrologer[0]->primarySkill = implode(",", $primarySkill);
                $astrologer[0]->astrologer_type = implode(",", $astrologerTypeNames);
                $astrologer[0]->astrologerRating = $rating;
                $astrologer[0]->rating = $avgRating;
                $astrologer[0]->totalReviews = $ratingSummary['count'];
                $astrologer[0]->isFreeAvailable = $isFreeAvailable;
                $astrologer[0]->similiarConsultant = $similiar;
                // $astrologer[0]->courseBadges = $course;
                $astrologer[0]->chat_discounted_rate = $astrologer[0]->isDiscountedPrice
                    ? ($astrologer[0]->reportRate - ($astrologer[0]->reportRate * $astrologer[0]->chat_discount / 100))
                    : 0;

                $astrologer[0]->chat_charge = $astrologer[0]->reportRate;

                $astrologer[0]->audio_discounted_rate = $astrologer[0]->isDiscountedPrice
                    ? ($astrologer[0]->charge - ($astrologer[0]->charge * $astrologer[0]->audio_discount / 100))
                    : 0;

                $astrologer[0]->video_discounted_rate = $astrologer[0]->isDiscountedPrice
                    ? ($astrologer[0]->videoCallRate - ($astrologer[0]->videoCallRate * $astrologer[0]->video_discount / 100))
                    : 0;

            }

            return response()->json([
                "message" => "get Astrologer Profile",
                "recordList" => $astrologer,
                'status' => 200,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function reportblockAstrologer(request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            $data = $req->only(
                'astrologerId',
                'reason',
            );

            //Validate the data
            $validator = Validator::make($data, [
                'astrologerId' => 'required',
                'reason' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $reportBlock = array(
                'astrologerId' => $req->astrologerId,
                'userId' => $id,
                'reason' => $req->reason,
            );
            DB::table('blockastrologer')->insert($reportBlock);
            return response()->json([
                "message" => "Block Astrologer",
                'status' => 200,
            ], 200);
            // $reports = DB::table('blockastrologer')

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function unblockAstrologer(Request $req)
    {
        // dd($req->all());
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            DB::table('blockastrologer')
                ->where('userId', '=', $id)
                ->where('astrologerId', '=', $req->astrologerId)
                ->delete();
            return response()->json([
                "message" => "UnBlock Astrologer",
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getBlockAstrologer(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            $blockAstrologer = DB::table('blockastrologer')->where('userId', '=', $id)->get();
            if ($blockAstrologer && count($blockAstrologer) > 0) {
                foreach ($blockAstrologer as $block) {
                    $astrologer = Astrologer::find($block->astrologerId);
                    $astrologerCategory = array_map('intval', explode(',', $astrologer->astrologerCategoryId));
                    $allSkill = array_map('intval', explode(',', $astrologer->allSkill));
                    $primarySkill = array_map('intval', explode(',', $astrologer->primarySkill));
                    $languages = array_map('intval', explode(',', $astrologer->languageKnown));
                    $allSkill = DB::table('skills')
                        ->whereIn('id', $allSkill)
                        ->select('name')
                        ->get();
                    $skill = $allSkill->pluck('name')->all();
                    $primarySkill = DB::table('skills')
                        ->whereIn('id', $primarySkill)
                        ->select('name')
                        ->get();
                    $primarySkill = $primarySkill->pluck('name')->all();
                    $astrologerCategory = DB::table('astrologer_categories')
                        ->whereIn('id', $astrologerCategory)
                        ->select('name')
                        ->get();
                    $astrologerCategory = $astrologerCategory->pluck('name')->all();
                    $languageKnown = DB::table('languages')
                        ->whereIn('id', $languages)
                        ->select('languageName')
                        ->get();
                    $languageKnown = $languageKnown->pluck('languageName')->all();
                    $block->languageKnown = implode(",", $languageKnown);
                    $block->astrologerCategoryId = implode(",", $astrologerCategory);
                    $block->allSkill = implode(",", $skill);
                    $block->primarySkill = implode(",", $primarySkill);
                    $block->profile = $astrologer->profileImage;
                    $block->astrologerName = $astrologer->name;
                    $block->experienceInYears = $astrologer->experienceInYears;
                }
            }
            return response()->json([
                "message" => "Get Block Astrologer",
                'status' => 200,
                'recordList' => $blockAstrologer,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }



    private function enrichChatHistoryDisplayFields($chatHistory): void
    {
        if (!$chatHistory) {
            return;
        }
        foreach ($chatHistory as $row) {
            $secs = (int) ($row->billed_seconds ?? 0);
            if ($secs <= 0 && !empty($row->active_started_at) && !empty($row->billed_at)) {
                $secs = max(0, \Carbon\Carbon::parse($row->active_started_at)->diffInSeconds(\Carbon\Carbon::parse($row->billed_at), false));
            }
            if ($secs <= 0 && !empty($row->totalMin)) {
                $secs = (int) $row->totalMin * 60;
            }
            $row->duration_seconds = $secs;
            $row->formatted_duration = \App\Services\CallBillingService::formatDuration($secs);
        }
    }

    private function enrichCallHistoryDisplayFields($callHistory): void
    {
        if (!$callHistory) {
            return;
        }
        foreach ($callHistory as $row) {
            $secs = (int) ($row->duration_seconds ?? 0);
            if ($secs <= 0 && !empty($row->totalMin)) {
                $secs = (int) $row->totalMin * 60;
            }
            $row->duration_seconds = $secs;
            $row->formatted_duration = \App\Services\CallBillingService::formatDuration($secs);
            $row->call_type_label = ((int) ($row->call_type ?? 10) === 11) ? 'Video Call' : 'Audio Call';
        }
    }

    public function getUserById(Request $req)
    {
        try {

            $data = $req->only([
                'userId',
            ]);
            $validator = Validator::make($data, [
                'userId' => 'required',
            ]);

            //Send failed response if request is not valid
            if ($validator->fails()) {
                return response()->json(['error' => $validator->errors(), 'status' => 400], 400);
            }

            // Only the user themself or an astrologer may view a customer profile
            $caller = resolveUserAndToken($req);
            if (empty($caller['status'])) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            if ((int) $caller['user']->id !== (int) $req->userId
                && !DB::table('astrologers')->where('userId', $caller['user']->id)->exists()) {
                return response()->json(['error' => 'Forbidden', 'status' => 403], 403);
            }

            $user = DB::table('users')
                ->where('id', '=', $req->userId)
                ->get()
                ->map(function ($u) {
                    unset($u->password, $u->remember_token);
                    return $u;
                });
            if ($user) {
                $follower = DB::table('astrologer_followers')
                    ->join('astrologers', 'astrologer_followers.astrologerId', '=', 'astrologers.id')
                    ->where('astrologer_followers.userId', '=', $req->userId)
                    ->select('astrologers.*', 'astrologer_followers.created_at as followingDate')
                    ->orderBy('astrologer_followers.id', 'DESC')
                    ->get();
                if ($follower && count($follower) > 0) {
                    foreach ($follower as $follow) {
                        $languages = DB::table('languages')
                            ->whereIn('id', explode(',', $follow->languageKnown))
                            ->select('languageName')
                            ->get();

                        $allSkill = DB::table('skills')
                            ->whereIn('id', explode(',', $follow->languageKnown))
                            ->get('name');
                        $follow->languageKnown = $languages;
                        $follow->allSkill = $allSkill;
                    }
                }
                $orderRequest = UserOrder::join('product_categories', 'product_categories.id', '=', 'order_request.productCategoryId')
                    ->join('astromall_products', 'astromall_products.id', '=', 'order_request.productId')
                    ->join('order_addresses', 'order_addresses.id', '=', 'order_request.orderAddressId')
                    ->where('order_request.userId', '=', $req->userId)
                    ->where('order_request.orderType', '=', 'astromall');


                $orderRequestCount = $orderRequest->count();
                $orderRequest->select(
                    'order_request.*',
                    'product_categories.name as productCategory'
                    ,
                    'astromall_products.productImage',
                    'astromall_products.amount as productAmount',
                    'astromall_products.description',
                    'order_addresses.name as orderAddressName',
                    'order_addresses.phoneNumber',
                    'order_addresses.flatNo',
                    'order_addresses.locality',
                    'order_addresses.landmark',
                    'order_addresses.city',
                    'order_addresses.state',
                    'order_addresses.country',
                    'order_addresses.pincode',
                    'astromall_products.name as productName'
                )->addSelect(DB::raw("CONCAT('" . route('order.invoice', '') . "/', order_request.id) as invoice_link"));

                $orderRequest->orderBy('order_request.id', 'DESC');
                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $orderRequest->skip($req->startIndex);
                    $orderRequest->take($req->fetchRecord);
                }
                $orderRequest = $orderRequest->get();

                $giftList = AstrologerGift::join('gifts', 'gifts.id', 'astrologer_gifts.giftId')
                    ->join('astrologers', 'astrologers.id', '=', 'astrologer_gifts.astrologerId')
                    ->where('astrologer_gifts.userId', '=', $req->userId);

                $giftListCount = $giftList->count();
                $giftList->select('gifts.name as giftName', 'astrologer_gifts.*', 'astrologers.id as astrologerId', 'astrologers.name as astrolgoerName', 'astrologers.contactNo');

                $giftList->orderBy('astrologer_gifts.id', 'DESC');
                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $giftList->skip($req->startIndex);
                    $giftList->take($req->fetchRecord);
                }
                $giftList = $giftList->get();

                $chatHistory = ChatRequest::join('astrologers as astr', 'astr.id', '=', 'chatrequest.astrologerId')
                    ->where('chatrequest.userId', '=', $req->userId)
                    ->where('chatrequest.chatStatus', '=', 'Completed');

                $chatHistoryCount = $chatHistory->count();
                $chatHistory->select(
                    'chatrequest.*',
                    'astr.id as astrologerId',
                    'astr.name as astrologerName',
                    'astr.contactNo',
                    'astr.profileImage',
                    'astr.charge'
                );
                $chatHistory->orderBy('chatrequest.id', 'DESC');
                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $chatHistory->skip($req->startIndex);
                    $chatHistory->take($req->fetchRecord);
                }
                $chatHistory = $chatHistory->get();
                if ($chatHistory && count($chatHistory) > 0) {
                    for ($i = 0; $i < count($chatHistory); $i++) {
                        $chatHistory[$i]->isFreeSession = $chatHistory[$i]->isFreeSession ? true : false;
                    }
                    $this->enrichChatHistoryDisplayFields($chatHistory);
                    // review fields (can_review only for the customer's own eligible, unreviewed chats)
                    \App\Services\ReviewService::annotate($chatHistory, 'chat', fn($c) => $c->id, (int) $caller['user']->id);
                }

                $AichatHistory = AiChatHistory::join('aiastrologers as astr', 'astr.id', '=', 'ai_chat_histories.ai_astrologer_id')
                    ->where('ai_chat_histories.user_id', '=', $req->userId);

                $AichatHistoryCount = $AichatHistory->count();
                $AichatHistory->select(
                    'ai_chat_histories.*',
                    'astr.id as astrologerId',
                    'astr.name as astrologerName'
                    ,
                    'astr.image',
                    'astr.chat_charge'
                );
                $AichatHistory->orderBy('ai_chat_histories.id', 'DESC');
                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $AichatHistory->skip($req->startIndex);
                    $AichatHistory->take($req->fetchRecord);
                }
                $AichatHistory = $AichatHistory->get();
                if ($AichatHistory && count($AichatHistory) > 0) {
                    for ($i = 0; $i < count($AichatHistory); $i++) {
                        $AichatHistory[$i]->is_free = $AichatHistory[$i]->is_free ? true : false;
                    }
                }

                $callHistory = CallRequest::join('astrologers as astro', 'astro.id', '=', 'callrequest.astrologerId')
                    ->where('callrequest.userId', '=', $req->userId)
                    ->where('callrequest.callStatus', '=', 'Completed');
                $callHistoryCount = $callHistory->count();
                $callHistory->select(
                    'callrequest.*',
                    'astro.id as astrologerId',
                    'astro.name as astrologerName',
                    'astro.contactNo',
                    'astro.profileImage',
                    'astro.charge'
                );
                $callHistory->orderBy('callrequest.id', 'DESC');

                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $callHistory->skip($req->startIndex);
                    $callHistory->take($req->fetchRecord);
                }
                $callHistory = $callHistory->get();
                if ($callHistory && count($callHistory) > 0) {
                    for ($i = 0; $i < count($callHistory); $i++) {
                        $callHistory[$i]->isFreeSession = $callHistory[$i]->isFreeSession ? true : false;
                    }
                    $this->enrichCallHistoryDisplayFields($callHistory);
                    // review fields: audio_call (call_type 10) / video_call (call_type 11)
                    \App\Services\ReviewService::annotate($callHistory, fn($c) => \App\Services\ReviewService::callType($c), fn($c) => $c->id, (int) $caller['user']->id);
                }

                $Pendingchat = CallRequest::join('astrologers as astro', 'astro.id', '=', 'callrequest.astrologerId')
                    ->where('callrequest.userId', '=', $req->userId)
                    ->where('callrequest.callStatus', '=', 'Pending');
                $PendingchatCount = $Pendingchat->count();
                $Pendingchat->select(
                    'callrequest.*',
                    'astro.id as astrologerId',
                    'astro.name as astrologerName',
                    'astro.contactNo',
                    'astro.profileImage',
                    'astro.charge'
                );
                $Pendingchat->orderBy('callrequest.id', 'DESC');

                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $Pendingchat->skip($req->startIndex);
                    $Pendingchat->take($req->fetchRecord);
                }
                $Pendingchat = $Pendingchat->get();
                if ($Pendingchat && count($Pendingchat) > 0) {
                    for ($i = 0; $i < count($Pendingchat); $i++) {
                        $Pendingchat[$i]->isFreeSession = $Pendingchat[$i]->isFreeSession ? true : false;
                    }
                }

                $Pendingcall = CallRequest::join('astrologers as astro', 'astro.id', '=', 'callrequest.astrologerId')
                    ->where('callrequest.userId', '=', $req->userId)
                    ->where('callrequest.callStatus', '=', 'Pending');
                $PendingcallCount = $Pendingcall->count();
                $Pendingcall->select(
                    'callrequest.*',
                    'astro.id as astrologerId',
                    'astro.name as astrologerName',
                    'astro.contactNo',
                    'astro.profileImage',
                    'astro.charge'
                );
                $Pendingcall->orderBy('callrequest.id', 'DESC');

                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $Pendingcall->skip($req->startIndex);
                    $Pendingcall->take($req->fetchRecord);
                }
                $Pendingcall = $Pendingcall->get();
                if ($Pendingcall && count($Pendingcall) > 0) {
                    for ($i = 0; $i < count($Pendingcall); $i++) {
                        $Pendingcall[$i]->isFreeSession = $Pendingcall[$i]->isFreeSession ? true : false;
                    }
                }

                // 1. Fetch Kundli Reports (from user_reports)
                $kundliReports = UserReport::leftJoin('astrologers as astro', 'astro.id', '=', 'user_reports.astrologerId')
                    ->leftJoin('report_types', 'report_types.id', '=', 'user_reports.reportType')
                    ->leftJoin('report_plans', 'report_plans.id', '=', 'user_reports.reportType')
                    ->where('user_reports.userId', '=', $req->userId)
                    ->select(
                        'user_reports.*',
                        DB::raw("CONVERT_TZ(user_reports.created_at, '+00:00', '+05:30') as created_at"),
                        'astro.id as astrologerId',
                        DB::raw("COALESCE(NULLIF(astro.displayName, ''), astro.name, 'Astrologer') as astrologerName"),
                        'astro.contactNo',
                        'astro.profileImage',
                        'astro.reportRate as reportPrice',
                        'report_plans.title as plan_title',
                        'report_types.title as type_title'
                    )
                    ->orderBy('user_reports.id', 'DESC')
                    ->get();

                $formattedKundli = [];
                foreach ($kundliReports as $kr) {
                    $exactName = $kr->plan_title ?: ($kr->type_title ?: ($kr->comments ?: 'Kundli Report'));
                    if (preg_match('/^Report:\s*([^|]+)/i', $exactName, $matches)) {
                        $exactName = trim($matches[1]);
                    }

                    $isMatchMaking = (
                        $kr->reportType == 8 ||
                        $kr->reportType == 23 ||
                        $kr->reportType == 24 ||
                        $kr->reportType == 27 ||
                        $kr->reportType == 28 ||
                        stripos($exactName, 'Match Making') !== false ||
                        stripos($exactName, 'Kundli Matching') !== false ||
                        stripos($exactName, 'Compatibility') !== false ||
                        stripos($kr->comments ?? '', 'Match Making') !== false ||
                        stripos($kr->comments ?? '', 'Kundli Matching') !== false
                    );

                    $reportCategory = $isMatchMaking ? 'Match Making Report' : 'Kundli PDF';
                    $reportTypeCategory = $isMatchMaking ? 'Match Making Report' : 'Kundli PDF';
                    $reportKind = $isMatchMaking ? 'matchmaking' : 'kundli';
                    $pendingName = $isMatchMaking ? 'Match Making Report (Pending)' : 'Kundli Report (Pending)';

                    $hasFile = !empty($kr->reportFile);
                    $krPdfUrl = $hasFile ? (Str::startsWith($kr->reportFile, ['http://', 'https://']) ? $kr->reportFile : asset($kr->reportFile)) : null;
                    $krPdfName = $hasFile ? basename($kr->reportFile) : $pendingName;

                    $kRate = $kr->reportRate ?: ($kr->reportPrice ?: 0);
                    $kRateFloat = (float) $kRate;
                    $kRateFormatted = (floor($kRateFloat) == $kRateFloat) ? (string) ((int) $kRateFloat) : (string) $kRateFloat;

                    $item = (object) [
                        'id' => $kr->id,
                        'userId' => $kr->userId,
                        'report_type_category' => $reportTypeCategory,
                        'report_category' => $reportCategory,
                        'report_kind' => $reportKind,
                        'is_kundli_pdf' => !$isMatchMaking,
                        'is_matchmaking' => $isMatchMaking,
                        'is_remedies_pdf' => false,
                        'exact_name' => $exactName,
                        'report_name' => $exactName,
                        'title' => $exactName,
                        'reportTypeName' => $isMatchMaking ? $exactName : ('Kundli PDF - ' . $exactName),
                        'actual_pdf_name' => $krPdfName,
                        'pdf_name' => $krPdfName,
                        'pdf_url' => $krPdfUrl,
                        'reportFile' => $krPdfUrl,
                        'isFileUpload' => $hasFile,
                        'status' => $hasFile ? 'Completed' : 'Pending',
                        'reportRate' => $kRateFormatted,
                        'reportPrice' => $kRateFormatted,
                        'amount' => $kRateFormatted,
                        'charge' => $kRateFormatted,
                        'price' => $kRateFormatted,
                        'payableAmount' => $kRateFormatted,
                        'totalPayable' => $kRateFormatted,
                        'firstName' => $kr->firstName,
                        'lastName' => $kr->lastName,
                        'userName' => trim(($kr->firstName ?? '') . ' ' . ($kr->lastName ?? '')),
                        'astrologerName' => $kr->astrologerName,
                        'comments' => $kr->comments,
                        'birthDate' => $kr->birthDate,
                        'birthTime' => $kr->birthTime,
                        'birthPlace' => $kr->birthPlace,
                        'created_at' => $kr->created_at,
                        'timestamp' => strtotime($kr->created_at),
                    ];
                    $formattedKundli[] = $item;
                }

                // 2. Fetch Purchased Remedies Reports (from report_purchases & report_products)
                $remediesPurchases = DB::table('report_purchases')
                    ->join('report_products', 'report_products.id', '=', 'report_purchases.report_product_id')
                    ->where('report_purchases.user_id', '=', $req->userId)
                    ->whereIn(DB::raw('LOWER(report_purchases.payment_status)'), ['success', 'paid'])
                    ->select(
                        'report_purchases.*',
                        DB::raw("CONVERT_TZ(report_purchases.created_at, '+00:00', '+05:30') as created_at"),
                        'report_products.title as product_title',
                        'report_products.price as product_price',
                        'report_products.pdf_file_path',
                        'report_products.image as product_image'
                    )
                    ->orderBy('report_purchases.id', 'DESC')
                    ->get();

                $formattedRemedies = [];
                foreach ($remediesPurchases as $rp) {
                    $rawPdfs = $rp->pdf_file_path;
                    if (is_string($rawPdfs)) {
                        $decoded = json_decode($rawPdfs, true);
                        $rawPdfs = is_array($decoded) ? $decoded : [$rawPdfs];
                    }
                    if (!is_array($rawPdfs)) {
                        $rawPdfs = [];
                    }
                    $firstPdfPath = !empty($rawPdfs) ? $rawPdfs[0] : null;
                    $actualPdfName = $firstPdfPath ? basename($firstPdfPath) : 'Remedies PDF';
                    $pdfUrl = $firstPdfPath ? (Str::startsWith($firstPdfPath, ['http://', 'https://']) ? $firstPdfPath : asset($firstPdfPath)) : null;

                    $amtPaid = $rp->amount_paid ?: ($rp->product_price ?? 51);
                    $amtFloat = (float) $amtPaid;
                    $amtFormatted = (floor($amtFloat) == $amtFloat) ? (string) ((int) $amtFloat) : (string) $amtFloat;

                    $cleanTitle = trim($rp->product_title);
                    $displayPdfName = $cleanTitle . '.pdf';
                    $pdfCount = count($rawPdfs);
                    $isMulti = $pdfCount > 1;
                    $countBadge = $isMulti ? ($pdfCount . ' PDFs Bundle') : ($pdfCount . ' PDF');
                    $countText = $isMulti ? ($pdfCount . ' PDFs Included') : '1 PDF Included';

                    $item = (object) [
                        'id' => $rp->id,
                        'userId' => $rp->user_id,
                        'report_product_id' => $rp->report_product_id,
                        'report_type_category' => 'Remedies PDF',
                        'report_category' => 'Remedies PDF',
                        'report_kind' => 'remedies',
                        'is_kundli_pdf' => false,
                        'is_matchmaking' => false,
                        'is_remedies_pdf' => true,
                        'total_pdfs' => $pdfCount,
                        'total_files' => $pdfCount,
                        'pdf_count' => $pdfCount,
                        'file_count' => $pdfCount,
                        'totalPdfs' => $pdfCount,
                        'totalFiles' => $pdfCount,
                        'pdf_count_text' => $countText,
                        'badge_text' => $countBadge,
                        'is_bundle' => $isMulti,
                        'has_multiple_pdfs' => $isMulti,
                        'exact_name' => $rp->product_title,
                        'report_name' => $rp->product_title,
                        'title' => $rp->product_title,
                        'product_name' => $rp->product_title,
                        'download_name' => $displayPdfName,
                        'file_name' => $displayPdfName,
                        'actual_pdf_name' => $displayPdfName,
                        'pdf_name' => $displayPdfName,
                        'suggested_filename' => $displayPdfName,
                        'notification_title' => 'Download Complete',
                        'notification_body' => 'Click to open the ' . $rp->product_title,
                        'notification_subtitle' => 'Click to open the Remedies Report',
                        'reportTypeName' => 'Remedies PDF - ' . $rp->product_title,
                        'pdf_url' => $pdfUrl,
                        'reportFile' => $pdfUrl,
                        'isFileUpload' => !empty($pdfUrl),
                        'status' => 'Purchased',
                        'reportRate' => $amtFormatted,
                        'reportPrice' => $amtFormatted,
                        'amount' => $amtFormatted,
                        'price' => $amtFormatted,
                        'charge' => $amtFormatted,
                        'amount_paid' => $amtFormatted,
                        'payableAmount' => $amtFormatted,
                        'totalPayable' => $amtFormatted,
                        'firstName' => $user[0]->name ?? 'Self',
                        'lastName' => '',
                        'userName' => $user[0]->name ?? 'Self',
                        'astrologerName' => 'Remedies Report',
                        'comments' => 'Purchased Remedies PDF',
                        'created_at' => $rp->created_at,
                        'timestamp' => strtotime($rp->created_at),
                    ];
                    $formattedRemedies[] = $item;
                }

                // 3. Merge and Sort descending by timestamp
                $mergedReports = array_merge($formattedKundli, $formattedRemedies);
                usort($mergedReports, function($a, $b) {
                    return $b->timestamp <=> $a->timestamp;
                });

                $reportHistoryCount = count($mergedReports);

                // Apply pagination slice
                $startIndex = (int) ($req->startIndex ?? 0);
                $fetchRecord = (int) ($req->fetchRecord ?? 20);
                if ($fetchRecord > 0) {
                    $reportHistory = array_slice($mergedReports, $startIndex, $fetchRecord);
                } else {
                    $reportHistory = $mergedReports;
                }

                $wallet = WalletTransaction::leftjoin('order_request', 'order_request.id', '=', 'wallettransaction.orderId')
                    ->leftjoin('astrologers', 'astrologers.id', '=', 'wallettransaction.astrologerId')
                    ->leftjoin('aiastrologers', 'aiastrologers.id', '=', 'wallettransaction.aiAstrologerId')
                    ->where('wallettransaction.userId', '=', $req->userId);

                $walletCount = $wallet->count();
                $wallet->select(
                    'wallettransaction.*',
                    'astrologers.name',
                    'order_request.totalMin',
                    'aiastrologers.name as aiastrologername'

                );
                $wallet->orderBy('wallettransaction.id', 'DESC');
                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $wallet->skip($req->startIndex);
                    $wallet->take($req->fetchRecord);
                }
                $wallet = $wallet->get();

                $payment = DB::table('payment')
                    ->where('userId', '=', $req->userId)
                    ->orderBy('id', 'DESC');
                $paymentCount = $payment->count();
                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $payment->skip($req->startIndex);
                    $payment->take($req->fetchRecord);
                }
                $payment = $payment->get();

                #---------puja history ------------------------------------
                $pujahistory = PujaOrder::leftjoin('astrologers', 'puja_orders.astrologer_id', '=', 'astrologers.id')
                    ->select('puja_orders.*', 'astrologers.name as astrologer_name')
                    ->where('puja_orders.user_id', '=', $req->userId)
                    ->orderBy('puja_orders.id', 'DESC');

                $pujaCount = $pujahistory->count();

                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $pujahistory->skip($req->startIndex);
                    $pujahistory->take($req->fetchRecord);
                }

                $pujahistory = $pujahistory->get();

                $pujahistory = $pujahistory->map(function ($item) {
                    $item->puja_images = json_decode($item->puja_images, true);
                    $item->package = [
                        'title' => $item->title,
                        'description' => $item->description
                    ];
                    unset($item->description, $item->title);

                    $pujaOrder = PujaOrder::find($item->id);
                    $item->pujaLink = $pujaOrder->Pujabroadcast($item->astrologer_id, false);
                    return $item;
                });

                # ----------- CallRequestApoinments History ------------
                $appointments = DB::table('call_request_apoinments')
                    ->join('callrequest', 'callrequest.id', '=', 'call_request_apoinments.callId')
                    ->leftJoin('astrologers', 'call_request_apoinments.astrologerId', '=', 'astrologers.id')
                    ->leftJoin('users', 'call_request_apoinments.userId', '=', 'users.id')
                    ->select(
                        'call_request_apoinments.id',
                        'users.name as userName',
                        'astrologers.name as astrologerName',
                        'astrologers.contactNo',
                        'astrologers.profileImage',
                        'astrologers.charge',
                        'callrequest.callStatus',
                        'callrequest.channelName',
                        'callrequest.token',
                        'callrequest.totalMin',
                        'callrequest.inr_usd_conversion_rate',
                        'callrequest.callRate',
                        'callrequest.deduction',
                        'callrequest.call_duration',
                        DB::raw("CONVERT_TZ(call_request_apoinments.created_at, '+00:00', '+05:30') as created_at"),
                        DB::raw("CONVERT_TZ(call_request_apoinments.updated_at, '+00:00', '+05:30') as updated_at"),
                        'callrequest.deductionFromAstrologer',
                        'callrequest.sId',
                        'callrequest.sId1',
                        'callrequest.chatId',
                        'callrequest.isFreeSession',
                        'callrequest.call_type',
                        'callrequest.call_method',
                        'callrequest.validated_till',
                        'callrequest.is_emergency',
                        'callrequest.IsSchedule',
                        'callrequest.schedule_date',
                        'callrequest.schedule_time',
                        'call_request_apoinments.amount',
                        'call_request_apoinments.call_duration as apoinment_call_duration',
                        'call_request_apoinments.call_method as apoinment_call_method',
                        'call_request_apoinments.status as apoinment_status',
                        'call_request_apoinments.IsActive as apoinment_is_active'
                    )
                    ->where('call_request_apoinments.userId', '=', $req->userId)
                    ->orderBy('call_request_apoinments.id', 'DESC');

                $appoinmentsCount = $appointments->count();

                if ($req->startIndex >= 0 && $req->fetchRecord) {
                    $appointments->skip($req->startIndex);
                    $appointments->take($req->fetchRecord);
                }

                $appointments = $appointments->get();

                if ($appointments && count($appointments) > 0) {
                    foreach ($appointments as $a) {
                        $a->isFreeSession = $a->isFreeSession ? true : false;
                        $a->isSchedule = $a->IsSchedule ? true : false;
                        $a->isEmergency = $a->is_emergency ? true : false;
                    }
                }

                $notification = DB::table('user_notifications')
                    ->where('userId', '=', $req->userId)
                    ->get();

                $orderRequests = array(
                    'totalCount' => $orderRequestCount,
                    'order' => $orderRequest,
                );
                $giftLists = array(
                    'totalCount' => $giftListCount,
                    'gifts' => $giftList,
                );
                $chatHistorys = array(
                    'totalCount' => $chatHistoryCount,
                    'chatHistory' => $chatHistory,
                );
                $AichatHistorys = array(
                    'totalCount' => $AichatHistoryCount,
                    'chatHistory' => $AichatHistory,
                );
                $callHistorys = array(
                    'totalCount' => $callHistoryCount,
                    'callHistory' => $callHistory,
                );
                $Pendingcalls = array(
                    'PendingcallCount' => $PendingcallCount,
                    'Pendingcall' => $Pendingcall,
                );
                $Pendingchats = array(
                    'PendingchatCount' => $PendingchatCount,
                    'Pendingchat' => $Pendingchat,
                );
                $reportHistorys = array(
                    'totalCount' => $reportHistoryCount,
                    'reportHistory' => $reportHistory,
                );
                $wallets = array(
                    'totalCount' => $walletCount,
                    'wallet' => $wallet,
                );
                $payments = array(
                    'totalCount' => $paymentCount,
                    'payment' => $payment,
                );
                $pujahistorys = array(
                    'totalCount' => $pujaCount,
                    'pujaHistory' => $pujahistory,
                );

                $consultationBookings = \App\Models\ConsultationBooking::with('astrologer')
                    ->where('user_id', '=', $req->userId)
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->each(function ($cb) {
                        $cb->append(['service_name', 'images']);
                    });

                $user[0]->follower = $follower;
                $user[0]->orders = $orderRequests;
                $user[0]->sendGifts = $giftLists;
                $user[0]->chatRequest = $chatHistorys;
                $user[0]->callRequest = $callHistorys;
                $user[0]->AichatRequest = $AichatHistorys;
                $user[0]->reportRequest = $reportHistorys;
                $user[0]->walletTransaction = $wallets;
                $user[0]->paymentLogs = $payments;
                $user[0]->pujaOrder = $pujahistorys;
                $user[0]->notification = $notification;
                $user[0]->appointments = $appointments;
                $user[0]->consultationBookings = $consultationBookings;
                $user[0]->Pendingcall = $Pendingcalls;
                $user[0]->Pendingchat = $Pendingchats;


                // ✅ Image URL conversion (only addition)
                $allCollections = [
                    $user,
                    $follower ?? [],
                    $orderRequest ?? [],
                    $giftList ?? [],
                    $chatHistory ?? [],
                    $AichatHistory ?? [],
                    $callHistory ?? [],
                    $Pendingcall ?? [],
                    $Pendingchat ?? [],
                    $reportHistory ?? [],
                    $wallet ?? [],
                    $payment ?? [],
                    $pujahistory ?? [],
                    $appointments ?? [],
                ];

                foreach ($allCollections as $collection) {
                    if (!empty($collection)) {
                        foreach ($collection as $item) {
                            foreach (['productImage', 'profile', 'profileImage', 'image'] as $imgField) {
                                if (isset($item->$imgField) && !empty($item->$imgField)) {
                                    if (!preg_match('/^https?:\/\//i', $item->$imgField)) {
                                        $item->$imgField = asset($item->$imgField);
                                    }
                                }
                            }
                        }
                    }
                }

                return response()->json([
                    "message" => "Get User Successfully",
                    "status" => 200,
                    "recordList" => $user,
                ], 200);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }



    public function validateSession(Request $req)
    {
        try {
            $user = User::find($req->id);

            // Authenticate user using API guard

            $token = auth('api')->login($user);

            // $user = Auth::guard('api')->user();

            // if (!$token) {
            // $user = $req->contactNo
            //     ? User::where('contactNo', $req->contactNo)->first()
            //     : User::where('email', $req->email)->first();
            //  $token = auth('api')->login($user);
            // // Check if the user is authenticated via API guard
            // // if (!Auth::guard('api')->user()) {
            if (!$token) {
                return response()->json([
                    'success' => false,
                    'message' => 'Login credentials are invalid.',
                ], 400);
            } else {
                // Get the authenticated user
                // $user = Auth::guard('api')->user();
                // $user = User::find($user->id);

                // Add session token info
                $user->sessionToken = $req->header('Authorization');
                $user->token_type = 'Bearer';

                $userWalletAmount = (float) (UserWallet::where('userId', $user->id)->value('amount') ?? 0);
                $user->totalWalletAmount = round($userWalletAmount, 2);
                $user->currencyCode = 'INR';
                $user->currencySymbol = DB::table('systemflag')->where('name', 'currencySymbol')->value('value') ?? '₹';
                if (empty($user->countryCode)) {
                    $astroCode = DB::table('astrologers')->where('userId', $user->id)->value('countryCode');
                    $user->countryCode = $astroCode ?: (strtolower((string) ($user->country ?? '')) === 'india' ? '+91' : null);
                }

                // Convert isProfileComplete to boolean
                $user->isProfileComplete = $user->isProfileComplete == 1 ? true : false;

                // ⭐ Image Path Conversion Function
                $convertToAsset = function ($value) {
                    if (empty($value))
                        return null;

                    // If already a full URL (DigitalOcean or other)
                    if (Str::startsWith($value, ['http://', 'https://'])) {
                        return $value;
                    }

                    // Otherwise convert using asset()
                    return asset($value);
                };

                // List of image fields to convert
                $fieldsToConvert = [
                    'profile',
                    'aadhar_card',
                    'pan_card',
                    'certificate',
                    'astro_video',
                    'banner',
                    'cover_photo',
                ];

                // Convert each image path
                foreach ($fieldsToConvert as $field) {
                    if (isset($user->$field)) {
                        $user->$field = $convertToAsset($user->$field);
                    }
                }

                $isFreeChat = DB::table('systemflag')->where('name', 'FirstFreeChat')->select('value')->first();
                $isFreeAvailable = true;
                if ($isFreeChat->value == 1) {
                    if ($user->id) {
                        $isChatRequest = DB::table('chatrequest')->where('userId', $user->id)->where('chatStatus', '=', 'Completed')->first();
                        $isCallRequest = DB::table('callrequest')->where('userId', $user->id)->where('callStatus', '=', 'Completed')->first();
                        $isFreeAvailable = !($isChatRequest || $isCallRequest);
                    }
                } else {
                    $isFreeAvailable = false;
                }
                $user->is_freechat = $isFreeAvailable;

                // Get system flags
                $systemFlag = DB::table('systemflag')->get();
                $modifiedSystemFlag = $systemFlag->map(function ($flag) use ($user) {
                    // Currency symbol adjustment
                    if ($flag->name === 'currencySymbol') {
                        $normCc = ltrim(trim((string) ($user->countryCode ?? '')), '+');
                        $flag->value = ($normCc === '' || $normCc === '91') ? '₹' : '$';
                    }

                    // Make file URLs absolute
                    if (isset($flag->valueType) && strtolower($flag->valueType) === 'file' && !empty($flag->value)) {
                        $flag->value = asset(str_replace('\\', '/', $flag->value));
                    }

                    return $flag;
                });

                $user->systemFlagNameList = $modifiedSystemFlag;


                return response()->json([
                    'status' => 200,
                    'recordList' => $user,
                ], 200);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }


    public function validateSessionForAstrologer(Request $req)
    {
        try {
            // Resolve the JWT the same way api.auth does (the bare 'api' guard looks users up by contactNo, not id)
            $authUser = resolveUserAndToken($req)['user'] ?? Auth::guard('api')->user();
            if (!$authUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'Login credentials are invalid.',
                ], 400);
            } else {
                $astrologer = DB::Table('astrologers')->where('userId', '=', $authUser->id)->get();
                if ($astrologer) {

                    if ($astrologer[0]->isVerified <= 0) {
                        return response()->json([
                            'message' => 'Your Account is not verified from admin',
                            'status' => 400,
                        ], 400);
                    }

                    $astrologer[0]->allSkill = array_map('intval', explode(',', $astrologer[0]->allSkill));
                    $astrologer[0]->primarySkill = array_map('intval', explode(',', $astrologer[0]->primarySkill));
                    $astrologer[0]->languageKnown = array_map('intval', explode(',', $astrologer[0]->languageKnown));
                    $astrologer[0]->astrologerCategoryId =
                        array_map('intval', explode(',', $astrologer[0]->astrologerCategoryId));
                    $allSkill = DB::table('skills')
                        ->whereIn('id', $astrologer[0]->allSkill)
                        ->select('name', 'id')
                        ->get();
                    $primarySkill = DB::table('skills')
                        ->whereIn('id', $astrologer[0]->primarySkill)
                        ->select('name', 'id')
                        ->get();
                    $languageKnown = DB::table('languages')
                        ->whereIn('id', $astrologer[0]->languageKnown)
                        ->select('languageName', 'id')
                        ->get();
                    $category = DB::table('astrologer_categories')
                        ->whereIn('id', $astrologer[0]->astrologerCategoryId)
                        ->select('name', 'id')
                        ->get();
                    $astrologer[0]->allSkill = $allSkill;
                    $astrologer[0]->primarySkill = $primarySkill;
                    $astrologer[0]->languageKnown = $languageKnown;
                    $astrologer[0]->astrologerCategoryId = $category;
                    $astrologerAvailability = DB::table('astrologer_availabilities')
                        ->where('astrologerId', '=', $astrologer[0]->id)
                        ->get();
                    $working = [];
                    if ($astrologerAvailability && count($astrologerAvailability) > 0) {
                        $day = [];

                        $day = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                        foreach ($day as $days) {
                            $day = array(
                                'day' => $days,
                            );
                            $currentday = $days;
                            $result =
                                array_filter(json_decode($astrologerAvailability), function ($event) use ($currentday) {
                                    return $event->day === $currentday;
                                });
                            $ti = [];

                            foreach ($result as $available) {
                                $time = array(
                                    'fromTime' => $available->fromTime,
                                    'toTime' => $available->toTime,
                                );
                                array_push($ti, $time);

                            }
                            $weekDay = array(
                                'day' => $days,
                                'time' => $ti,
                            );
                            array_push($working, $weekDay);
                        }

                    }
                    $astrologer[0]->astrologerAvailability = $working;
                }
                $astrologer[0]->sessionToken = $req->header('Authorization');
                $astrologer[0]->token_type = 'Bearer';

                $astrologer[0]->documentMap = $this->buildDocumentMap($astrologer[0]);


                return response()->json([
                    'status' => 200,
                    'recordList' => $astrologer[0],
                ], 200);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getUserProfile(Request $req)
    {
        try {
            $userProfile = DefaultProfile::query()->where('isActive', true)->get();
            return response()->json([
                'status' => 200,
                "message" => "Get Profile Successfully",
                'recordList' => $userProfile,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getUserdetails()
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $data = Auth::guard('api')->user();
            $userWallet = UserWallet::query()
                ->where('userId', '=', $data['id'])
                ->get();
            if ($userWallet && count($userWallet) > 0) {
                $data->totalWalletAmount = $userWallet[0]->amount;
            } else {
                $data->totalWalletAmount = 0;
            }
            return response()->json([
                'status' => 200,
                "message" => "Get Profile Successfully",
                'userDetails' => $data,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getAstrologerdetails()
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $data = Auth::guard('api')->user();
            $userWallet = UserWallet::query()
                ->where('userId', '=', $data['id'])
                ->get();

            $astrologer = DB::table('astrologers')->where('astrologers.userId', '=', $data['id'])->get();

            $walletBal = ($userWallet && count($userWallet) > 0) ? (float) $userWallet[0]->amount : 0.0;
            $data->totalWalletAmount = $walletBal;
            $data->walletAmount = $walletBal;

            if ($astrologer && count($astrologer) > 0) {
                if (empty($data->countryCode)) {
                    $data->countryCode = !empty($astrologer[0]->countryCode)
                        ? $astrologer[0]->countryCode
                        : (strtolower((string) ($data->country ?? '')) === 'india' ? '+91' : null);
                }
                $summary = WalletController::computeAstrologerSummary((int) $astrologer[0]->id, (int) $astrologer[0]->userId);
                $data->totalEarning = $summary['totalEarning'];
                $astrologer[0]->totalWalletAmount = $summary['totalWalletAmount'];
                $astrologer[0]->walletAmount = $summary['walletAmount'];
                $astrologer[0]->totalEarning = $summary['totalEarning'];
                $data->astrologerId = $astrologer[0]->id;
                if (empty($astrologer[0]->displayName)) {
                    $astrologer[0]->displayName = $astrologer[0]->name;
                }

                $astrologer[0]->documentMap = $this->buildDocumentMap($astrologer[0]);

                if (!empty($astrologer[0]->profileImage)) {
                    $astrologer[0]->profileImage = $this->documentUrl($astrologer[0]->profileImage);
                }
                foreach (['aadhar_card', 'aadhar_card_front', 'aadhar_card_front_page', 'aadhar_card_back', 'aadhar_card_back_page', 'pan_card', 'certificate', 'certificate_test', 'astro_video'] as $field) {
                    if (!empty($astrologer[0]->$field)) {
                        $astrologer[0]->$field = $this->documentUrl($astrologer[0]->$field);
                    }
                }

                if (!empty($astrologer[0]->other_images)) {
                    $rawOther = is_string($astrologer[0]->other_images) ? json_decode($astrologer[0]->other_images, true) : $astrologer[0]->other_images;
                    if (is_array($rawOther)) {
                        $astrologer[0]->other_images = array_values(array_filter(array_map(function ($item) {
                            if (empty($item)) return null;
                            if (is_string($item)) {
                                $ext = strtolower(pathinfo(parse_url($item, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                                return [
                                    'url' => Str::startsWith($item, ['http://', 'https://']) ? $item : asset($item),
                                    'path' => $item,
                                    'type' => in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']) ? 'video' : 'image'
                                ];
                            }
                            if (is_array($item)) {
                                $path = $item['path'] ?? ($item['url'] ?? '');
                                $ext = strtolower(pathinfo(parse_url($path, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                                return [
                                    'url' => Str::startsWith($item['url'] ?? $path, ['http://', 'https://']) ? ($item['url'] ?? $path) : asset($item['url'] ?? $path),
                                    'path' => $path,
                                    'type' => $item['type'] ?? (in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']) ? 'video' : 'image')
                                ];
                            }
                            return null;
                        }, $rawOther)));
                    }
                } else {
                    $astrologer[0]->other_images = [];
                }

                $astrologer[0]->allSkill = array_map('intval', explode(',', $astrologer[0]->allSkill));
                $astrologer[0]->primarySkill = array_map('intval', explode(',', $astrologer[0]->primarySkill));
                $astrologer[0]->languageKnown = array_map('intval', explode(',', $astrologer[0]->languageKnown));
                $astrologer[0]->astrologerCategoryId = array_map('intval', explode(',', $astrologer[0]->astrologerCategoryId));

                $allSkill = DB::table('skills')->whereIn('id', $astrologer[0]->allSkill)->select('name', 'id')->get();
                $primarySkill = DB::table('skills')->whereIn('id', $astrologer[0]->primarySkill)->select('name', 'id')->get();
                $languageKnown = DB::table('languages')->whereIn('id', $astrologer[0]->languageKnown)->select('languageName', 'id')->get();
                $category = DB::table('astrologer_categories')->whereIn('id', $astrologer[0]->astrologerCategoryId)->select('name', 'id')->get();

                $astrologer[0]->allSkill = $allSkill;
                $astrologer[0]->primarySkill = $primarySkill;
                $astrologer[0]->languageKnown = $languageKnown;
                $astrologer[0]->astrologerCategoryId = $category;

                $astrologerTypeIds = !empty($astrologer[0]->astrologer_type) ? array_map('intval', explode(',', $astrologer[0]->astrologer_type)) : [];
                $astrologerTypeList = DB::table('astrologer_types')->whereIn('id', $astrologerTypeIds)->select('name', 'id')->get();
                $astrologer[0]->astrologer_type = $astrologerTypeList;

                $astrologer[0]->astrologerAvailability = AstrologerAvailability::getWeekSchedule($astrologer[0]->id);

                // Load Services
                $savedPujas = \App\Models\AstrologerPuja::with('puja')
                    ->where('astrologer_id', $astrologer[0]->id)->where('is_active', true)->get();
                $savedConsultations = \App\Models\AstrologerConsultationService::with('consultationType')
                    ->where('astrologer_id', $astrologer[0]->id)->where('is_active', true)->get();
                $savedReikiServices = \App\Models\AstrologerReikiService::with('reikiService')
                    ->where('astrologer_id', $astrologer[0]->id)->where('is_active', true)->get();

                $astrologer[0]->services = [
                    'pujas' => $savedPujas,
                    'consultations' => $savedConsultations,
                    'reiki' => $savedReikiServices,
                ];

            } else {
                $data->astrologerId = 0;
            }

            return response()->json([
                'status' => 200,
                "message" => "Get Profile Successfully",
                'userDetails' => $data,
                'recordList' => $astrologer,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getDocumentList()
    {
        try {
            $document = AstrologerDocument::query();
            return response()->json([
                'recordList' => $document->get(),
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    // Check Email Contact Exist
    public function checkemailContactExist(Request $req)
    {
        try {
            $data = $req->only('contactNo', 'email');

            $emailExists = DB::table('users')->where('email', $req->email)->whereNull('deleted_at')->exists();
            $contactExists = \App\Support\PhoneAccountLookup::astrologerContactExists((string) $req->contactNo);

            $messages = [];
            $status = 200;

            if ($emailExists && $contactExists) {
                $messages['email'] = 'Email already exists.';
                $messages['contact'] = 'Contact number already exists.';
                $status = 400;
            } elseif ($emailExists) {
                $messages['email'] = 'Email already exists.';
                $status = 400;
            } elseif ($contactExists) {
                $messages['contact'] = 'Contact number already exists.';
                $status = 400;
            }

            return response()->json([
                'messages' => $messages,
                'status' => $status,
            ], $status);

        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function resendOtp(Request $request)
    {
        if (!empty($request->contactNo)) {
            $mobile = (string) $request->contactNo;
            $mobileOtp = \App\Services\OtpService::generate();

            // Purpose: explicit (website) or whichever purposes were used for this number in the last hour.
            $purposes = \App\Support\OtpStore::validPurpose($request->purpose)
                ? [$request->purpose]
                : \App\Support\OtpStore::trackedPurposes($mobile);

            if ($limitMessage = \App\Services\OtpService::hitSendLimit($mobile)) {
                return $this->signupError(429, 'OTP_SEND_LIMIT', $limitMessage);
            }

            $sms = \App\Services\OtpService::sendSms($mobile, $mobileOtp);
            if ($sms['reason'] === 'config') {
                return $this->otpSendFailure($sms);
            }

            if ($sms['ok']) {
                foreach ($purposes as $purpose) {
                    \App\Services\OtpService::record($mobile, $mobileOtp, $purpose);
                }
                if (!$purposes) {
                    \Illuminate\Support\Facades\Log::warning('resendOtp: no purpose to record (no recent OTP for this number)');
                }
                $payload = [
                    'message' => 'OTP resend successfully!',
                    'status' => 200,
                ];
                if (config('otp.return_in_response', true)) {
                    $payload['mobile_otp'] = $mobileOtp; // Phase 2A compatibility only
                }
                return response()->json($payload, 200);
            } else {
                return $this->otpSendFailure($sms);
            }
        } else {
            return $this->signupError(400, 'FIELD_REQUIRED', 'Please enter your mobile number.');

        }
    }


    public function sendOtpMobileEmail(Request $req)
    {
        // 1. Input Validation and Sanitization
        $validated = $req->validate([
            'contactNo' => 'required|string',
            'email' => 'required|email',
            'countryCode' => 'nullable|string',
            'fromWeb' => 'nullable|boolean',
        ]);

        // 2. Generate OTPs
        $emailOtp = (string) random_int(100000, 999999);
        $mobileOtp = (string) random_int(100000, 999999);
        if (!empty($req->storedEmailOtp)) {
            $emailOtp = $req->storedEmailOtp;
        }
        if (!empty($req->storedMobileOtp)) {
            $mobileOtp = $req->storedMobileOtp;
        }

        // Phase 2A: per-phone limits for SMS sends; legacy stored*Otp contract kept until Phase 2C.
        $sendsMobileSms = in_array($req->otptype, ['both', 'mobile'], true);
        if ($sendsMobileSms && ($limitMessage = \App\Services\OtpService::hitSendLimit($req->contactNo))) {
            return response()->json(['message' => $limitMessage, 'status' => 429], 429);
        }

        try {
            if ($req->otptype == 'both') {
                // 3. Send Mobile OTP (via Fast2SMS, OtpService)
                $sms = \App\Services\OtpService::sendSms($req->contactNo, $mobileOtp);
                if ($sms['reason'] === 'config') {
                    return response()->json([
                        'message' => 'Fast2SMS credentials not found',
                        'status' => 500,
                    ], 500);
                }
                if ($sms['reason'] === 'transport') {
                    return response()->json([
                        'message' => 'cURL Error: ' . $sms['error'],
                        'status' => 500,
                    ], 500);
                }
                if (!$sms['ok']) {
                    return response()->json([
                        'message' => 'Failed to send Mobile OTP',
                        'status' => 400,
                        'data' => $sms['data'],
                    ], 400);
                }

                // 4. Send Email OTP
                $otpTemplate = EmailTemplate::where('name', 'partner_register_otp')->first();
                if (!$otpTemplate) {
                    return response()->json([
                        'message' => 'Email Template not found',
                        'status' => 400,
                    ], 400);
                }

                $logo = DB::table('systemflag')->where('name', 'AdminLogo')->value('value');
                $company_name = DB::table('systemflag')->where('name', 'AppName')->value('value');

                // $body = str_replace(
                //     ['{{$logo}}', '{{$company_name}}', '{{$otp}}'],
                //     [asset($logo), $company_name, $emailOtp],
                //     $otpTemplate->description
                // );

                // $body = html_entity_decode($body);

                // Mail::send([], [], function ($message) use ($otpTemplate, $body, $validated) {
                //     $message->to($validated['email'])
                //         ->subject($otpTemplate->subject)
                //         ->html($body);
                // });
            } elseif ($req->otptype == 'email') {
                // 4. Send Email OTP
                $otpTemplate = EmailTemplate::where('name', 'partner_register_otp')->first();
                if (!$otpTemplate) {
                    return response()->json([
                        'message' => 'Email Template not found',
                        'status' => 400,
                    ], 400);
                }

                $logo = DB::table('systemflag')->where('name', 'AdminLogo')->value('value');
                $company_name = DB::table('systemflag')->where('name', 'AppName')->value('value');

                // $body = str_replace(
                //     ['{{$logo}}', '{{$company_name}}', '{{$otp}}'],
                //     [asset($logo), $company_name, $emailOtp],
                //     $otpTemplate->description
                // );

                // $body = html_entity_decode($body);

                // Mail::send([], [], function ($message) use ($otpTemplate, $body, $validated) {
                //     $message->to($validated['email'])
                //         ->subject($otpTemplate->subject)
                //         ->html($body);
                // });
            } elseif ($req->otptype == 'mobile') {
                // 3. Send Mobile OTP (via Fast2SMS, OtpService)
                $sms = \App\Services\OtpService::sendSms($req->contactNo, $mobileOtp);
                if ($sms['reason'] === 'config') {
                    return response()->json([
                        'message' => 'Fast2SMS credentials not found',
                        'status' => 500,
                    ], 500);
                }
                if ($sms['reason'] === 'transport') {
                    return response()->json([
                        'message' => 'cURL Error: ' . $sms['error'],
                        'status' => 500,
                    ], 500);
                }
                if (!$sms['ok']) {
                    return response()->json([
                        'message' => 'Failed to send Mobile OTP',
                        'status' => 400,
                        'data' => $sms['data'],
                    ], 400);
                }
            }
            // Server-side record only for a server-generated OTP that was actually sent by SMS
            // (a client-supplied storedMobileOtp is never recorded as proof).
            if ($sendsMobileSms && empty($req->storedMobileOtp)) {
                \App\Services\OtpService::record($validated['contactNo'], $mobileOtp, 'astrologer_register');
            }

            // 5. Successful Response
            $payload = [
                'status' => 200,
                'message' => 'OTP sent successfully!',
                'mobile' => $validated['contactNo'],
            ];
            if (config('otp.return_in_response', true)) {
                // Phase 2A compatibility only; removed in Phase 2C.
                $payload['email_otp'] = $req->has('fromWeb') && $req->fromWeb ? base64_encode($mobileOtp) : $mobileOtp;
                $payload['mobile_otp'] = $req->has('fromWeb') && $req->fromWeb ? base64_encode($mobileOtp) : $mobileOtp;
            }
            return response()->json($payload, 200);

        } catch (\Exception $e) {
            // 6. Generic Error Handling
            return response()->json([
                'message' => 'An error occurred: ' . $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }


    public function AstrologerVideo(Request $req)
    {
        try {
            $validator = Validator::make($req->all(), [
                'astrologerId' => 'required|exists:astrologers,id',
                'astro_video' => 'required|file|mimes:mp4,mov,avi,mpeg,mpg,mkv,webm,flv,3gp|max:51200',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 400,
                    'error' => $validator->errors(),
                ], 400);
            }

            $astrologer = Astrologer::find($req->astrologerId);
            if (!$astrologer) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Astrologer not found.',
                ], 404);
            }

            $user = User::find($astrologer->userId);
            if (!$user) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Associated user not found.',
                ], 404);
            }

            $oldPath = $astrologer->astro_video;
            $newPath = $oldPath;

            if ($req->hasFile('astro_video')) {
                $file = $req->file('astro_video');

                $maxSize = 50 * 1024 * 1024;
                if ($file->getSize() > $maxSize) {
                    return response()->json([
                        'status' => 400,
                        'message' => 'The uploaded file exceeds the maximum allowed size of 50 MB.',
                    ], 400);
                }

                $fileContent = file_get_contents($file->getRealPath());
                $extension = $file->getClientOriginalExtension();
                $time = \Carbon\Carbon::now()->timestamp;
                $fileName = 'astrovideo_' . $user->id . '_' . $time . '.' . $extension;

                try {
                    $newPath = StorageHelper::uploadToActiveStorage($fileContent, $fileName, 'astrologer_videos');
                } catch (\Exception $ex) {
                    return response()->json([
                        'status' => 500,
                        'message' => 'Video upload failed: ' . $ex->getMessage(),
                    ], 500);
                }
            }

            $astrologer->astro_video = $newPath;
            $astrologer->save();

            return response()->json([
                'status' => 200,
                'message' => 'Astrologer video updated successfully!',
                'data' => [
                    'astrologer_id' => $astrologer->id,
                    'video_url' => $newPath,
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function setDiscountPrice(Request $request)
    {
        try {
            $validated = $request->validate([
                'astrologerId' => 'required|integer',
            ]);

            Astrologer::where('id', $request->astrologerId)->update([
                'chat_discount' => $request->chat_discount,
                'audio_discount' => $request->audio_discount,
                'video_discount' => $request->video_discount,
                'isDiscountedPrice' => $request->isDiscountedPrice,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }



    public function getAstrologerConsultationBookings(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'astrologerId' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            // Astrologer from the JWT (api.auth). The request astrologerId is used only while
            // CONSULT_REQUIRE_AUTH=false, and a mismatch is logged.
            $authUser = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
            $authAstro = $authUser ? DB::table('astrologers')->where('userId', $authUser->id)->first(['id']) : null;
            $listAstrologerId = $request->astrologerId;
            if (!$authAstro || (int) $authAstro->id !== (int) $request->astrologerId) {
                if (config('consultation.require_auth', false)) {
                    Log::warning('getAstrologerConsultationBookings refused: astrologerId does not match token');
                    if (!$authAstro) {
                        return response()->json(['message' => 'Unauthorized', 'status' => 403], 403);
                    }
                    $listAstrologerId = (int) $authAstro->id;
                } else {
                    Log::warning('getAstrologerConsultationBookings would use the token astrologer when CONSULT_REQUIRE_AUTH=true');
                }
            }

            $bookings = \App\Models\ConsultationBooking::with('user')
                ->where('astrologer_id', $listAstrologerId)
                ->orderBy('id', 'DESC')
                ->get()
                ->map(function ($booking) {
                    $booking->service_name = $booking->service_name; // From the accessor
                    $booking->images = $booking->images; // From the accessor
                    $booking->total_amount = (float) $booking->total_amount;

                    $status = 'Not Started';
                    try {
                        $now = \Carbon\Carbon::now();
                        $start = \Carbon\Carbon::parse($booking->booking_date . ' ' . $booking->booking_time);
                        $end = $start->copy()->addHours(1); // Assuming 1 hour duration

                        if (strtolower($booking->status) == 'completed') {
                            $status = 'Completed';
                        } elseif ($now >= $start && $now <= $end) {
                            $status = 'In Progress';
                        } elseif ($now > $end) {
                            $status = 'Completed';
                        }
                    } catch (\Exception $e) {
                        // ignore parsing error
                    }
                    $booking->progress_status = $status;

                    return $booking;
                });

            return response()->json([
                'recordList' => $bookings,
                'status' => 200,
                'message' => 'Consultation bookings fetched successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function acceptConsultationBooking(Request $request)
    {
        return app(\App\Http\Controllers\API\User\ConsultationBookingController::class)->acceptConsultationBooking($request);
    }

    public function rejectConsultationBooking(Request $request)
    {
        return app(\App\Http\Controllers\API\User\ConsultationBookingController::class)->rejectConsultationBooking($request);
    }

    public function getIncomingScheduledCalls(Request $request)
    {
        return app(\App\Http\Controllers\API\User\ConsultationBookingController::class)->getIncomingScheduledCalls($request);
    }

    public function acceptScheduledCall(Request $request)
    {
        return app(\App\Http\Controllers\API\User\ConsultationBookingController::class)->acceptScheduledCall($request);
    }

    public function rejectScheduledCall(Request $request)
    {
        return app(\App\Http\Controllers\API\User\ConsultationBookingController::class)->rejectScheduledCall($request);
    }

    public function getDegree(Request $req)
    {
        try {
            $degree = DegreeOrDiploma::query()->orderBy('id', 'DESC')->get();
            return response()->json(['recordList' => $degree, 'status' => 200], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => false, 'message' => $e->getMessage(), 'status' => 500], 500);
        }
    }

    public function getHighestQualification(Request $req)
    {
        try {
            $qualification = HighestQualification::query()->orderBy('id', 'DESC')->get();
            return response()->json(['recordList' => $qualification, 'status' => 200], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => false, 'message' => $e->getMessage(), 'status' => 500], 500);
        }
    }

    public function getMainSourceOfBusiness(Request $req)
    {
        try {
            $business = MainSourceOfBusiness::query()->orderBy('id', 'DESC')->get();
            return response()->json(['recordList' => $business, 'status' => 200], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => false, 'message' => $e->getMessage(), 'status' => 500], 500);
        }
    }

    public function getTravelCountry(Request $req)
    {
        try {
            $travel = TravelCountry::query()->orderBy('id', 'DESC')->get();
            return response()->json(['recordList' => $travel, 'status' => 200], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => false, 'message' => $e->getMessage(), 'status' => 500], 500);
        }
    }

    public function getFulltimeJob(Request $req)
    {
        try {
            $job = FulltimeJob::query()->orderBy('id', 'DESC')->get();
            return response()->json(['recordList' => $job, 'status' => 200], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => false, 'message' => $e->getMessage(), 'status' => 500], 500);
        }
    }

    // ======================================================================== sign-up error responses
    // Every sign-up / OTP failure returns: success=false, status, error_code, a plain-language message the app can
    // show as is, and (for form problems) errors = {field: message}. Technical details are logged with a short
    // reference code and never returned to the user.

    /** Friendly names used in validation messages ("Please enter your PAN card number."). */
    private const SIGNUP_FIELD_LABELS = [
        'astrologerCategoryId' => 'astrologer category', 'name' => 'full name', 'displayName' => 'display name',
        'email' => 'email address', 'contactNo' => 'mobile number', 'gender' => 'gender', 'birthDate' => 'date of birth',
        'dailyContribution' => 'daily available hours', 'languageKnown' => 'languages known', 'whatsappNo' => 'WhatsApp number',
        'aadharNo' => 'Aadhaar number', 'pancardNo' => 'PAN card number', 'ifscCode' => 'IFSC code', 'bankBranch' => 'bank branch',
        'bankName' => 'bank name', 'accountNumber' => 'bank account number', 'address' => 'address', 'astrologer_type' => 'astrologer type',
    ];

    private const SIGNUP_VALIDATION_MESSAGES = [
        'required' => 'Please enter your :attribute.',
        'string' => 'Please enter a valid :attribute.',
        'array' => 'Please select at least one :attribute.',
        'email.unique' => 'This email is already registered. Use another email or log in.',
        'contactNo.max' => 'Please enter a valid 10-digit mobile number.',
        'astrologer_type.required' => 'Please select at least one astrologer type.',
        'astrologerCategoryId.required' => 'Please select your astrologer category.',
        'gender.required' => 'Please select your gender.',
        'languageKnown.required' => 'Please select the languages you know.',
    ];

    private function signupError(int $status, string $code, string $message, array $errors = [], array $extra = [])
    {
        return response()->json(array_merge([
            'success' => false,
            'status' => $status,
            'error_code' => $code,
            'message' => $message,
        ], $errors ? ['errors' => $errors] : [], $extra), $status);
    }

    /** Logs the real error with a short reference and returns a generic, safe message. */
    private function signupServerError(\Throwable $e, string $context, array $extra = [])
    {
        $ref = strtoupper(\Illuminate\Support\Str::random(6));
        Log::error($context, ['ref' => $ref, 'error' => mb_substr($e->getMessage(), 0, 500), 'file' => $e->getFile(), 'line' => $e->getLine()]);
        return $this->signupError(500, 'SERVER_ERROR', "Something went wrong on our side. Please try again in a few minutes. (Ref: $ref)", [], array_merge(['error' => false, 'reference' => $ref], $extra));
    }

    private function signupValidationCode($validator): string
    {
        $failed = $validator->failed();
        if (isset($failed['email']['Unique'])) {
            return 'EMAIL_ALREADY_REGISTERED';
        }
        foreach ($validator->errors()->get('contactNo') as $msg) {
            if (str_contains($msg, 'already registered')) {
                return 'MOBILE_ALREADY_REGISTERED';
            }
        }
        foreach ($failed as $rules) {
            if (isset($rules['Required'])) {
                return 'FIELD_REQUIRED';
            }
        }
        return 'FIELD_INVALID';
    }

    /** Clear, user-facing result for an OTP that could not be sent; the provider's reason is logged by OtpService. */
    private function otpSendFailure(array $sms)
    {
        if (!empty($sms['ok'])) {
            return null;
        }
        if (($sms['reason'] ?? null) === 'config') {
            Log::error('OTP SMS not sent: SMS provider credentials/template missing (systemflag msg91AuthKey / msg91SendOtpTemplateId)');
        }
        // Status stays 400 (as before) so existing app builds treat it exactly like the old failure.
        return $this->signupError(400, 'OTP_SEND_FAILED', "We couldn't send the OTP right now. Please try again in a few minutes.");
    }

    /**
     * Checks services_json (pujas / consultations / reiki) before registration writes anything.
     * Each entry must reference an existing (and, for consultations/reiki, active) service, appear once, and have a
     * valid price (number from 0 up to the column limit); duration, if given, must be a positive whole number.
     */
    private function validateSignupServices($raw)
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return null;
        }
        $payload = is_string($raw) ? json_decode($raw, true) : $raw;
        if (!is_array($payload)) {
            return $this->signupError(400, 'SERVICES_INVALID', 'Your selected services could not be read. Please select your services again.', ['services_json' => 'Invalid service details.']);
        }

        $groups = [
            // group => [id key, table, name column, active column, label, max price (column size)]
            'pujas' => ['puja_id', 'pujas', 'puja_title', null, 'puja', 99999999.99],
            'consultations' => ['consultation_service_id', 'astrologer_types', 'name', 'isActive', 'consultation service', 999999.99],
            'reiki' => ['reiki_service_id', 'reiki_services', 'title', 'isActive', 'Reiki service', 999999.99],
        ];
        foreach ($groups as $group => [$idKey, $table, $nameCol, $activeCol, $kind, $maxPrice]) {
            if (empty($payload[$group])) {
                continue;
            }
            if (!is_array($payload[$group])) {
                return $this->signupError(400, 'SERVICES_INVALID', 'Your selected services could not be read. Please select your services again.', ["services.$group" => 'Invalid service details.']);
            }
            $seen = [];
            foreach (array_values($payload[$group]) as $entry) {
                $id = is_array($entry) ? filter_var($entry[$idKey] ?? null, FILTER_VALIDATE_INT) : false;
                if ($id === false || $id < 1) {
                    return $this->signupError(400, 'SERVICES_INVALID', "One of your selected {$kind}s is missing. Please select your services again.", ["services.$group" => "A selected $kind is missing its id."]);
                }
                $row = DB::table($table)->where('id', $id)->first();
                $name = $row ? (string) ($row->$nameCol ?? "#$id") : "#$id";
                if (!$row || ($activeCol && (int) ($row->$activeCol ?? 0) !== 1)) {
                    return $this->signupError(400, 'SERVICE_NOT_AVAILABLE', "\"$name\" is no longer available. Please choose another $kind.", ["services.$group" => "\"$name\" is not available."]);
                }
                if (isset($seen[$id])) {
                    return $this->signupError(400, 'DUPLICATE_SERVICE', "You selected \"$name\" twice. Please remove one and try again.", ["services.$group" => "\"$name\" is selected more than once."]);
                }
                $seen[$id] = true;
                $price = $entry['price'] ?? null;
                if ($price === null || $price === '' || !is_numeric($price) || (float) $price < 0 || (float) $price > $maxPrice) {
                    return $this->signupError(400, 'SERVICE_PRICE_MISSING', "Please enter a valid price for \"$name\".", ["services.$group" => "Price for \"$name\" is missing or invalid."]);
                }
                $duration = $entry['duration'] ?? null;
                if ($duration !== null && $duration !== '' && (filter_var($duration, FILTER_VALIDATE_INT) === false || (int) $duration < 1)) {
                    return $this->signupError(400, 'SERVICE_DURATION_INVALID', "Please enter a valid duration for \"$name\".", ["services.$group" => "Duration for \"$name\" is invalid."]);
                }
            }
        }
        return null;
    }
}
