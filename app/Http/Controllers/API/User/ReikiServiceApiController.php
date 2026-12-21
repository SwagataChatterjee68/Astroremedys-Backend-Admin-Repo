<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\ReikiService;
use Illuminate\Http\Request;

class ReikiServiceApiController extends Controller
{
    public function getReikiServices(Request $request)
    {
        try {
            $services = ReikiService::where('isActive', 1)
                ->orderBy('id', 'DESC')
                ->get();

            // Format image URLs
            $services = $services->map(function ($service) {
                if (!empty($service->image)) {
                    if (!preg_match('/^https?:\/\//', $service->image)) {
                        $service->image = asset($service->image);
                    }
                }
                return $service;
            });

            return response()->json([
                'recordList' => $services,
                'status' => 200,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getAstrologersForReikiService(Request $request)
    {
        try {
            $data = $request->only('reiki_service_id');
            $validator = \Illuminate\Support\Facades\Validator::make($data, [
                'reiki_service_id' => 'required|integer',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            // Fetch the reiki service to get title
            $reikiService = ReikiService::where('id', $request->reiki_service_id)
                ->where('isActive', 1)
                ->first();

            if (!$reikiService) {
                return response()->json([
                    'error'   => true,
                    'message' => 'Reiki Service not found or inactive.',
                    'status'  => 404,
                ], 404);
            }

            // Fetch all verified, active astrologers who are mapped to this specific reiki service
            $astrologersQuery = \Illuminate\Support\Facades\DB::table('astrologers')
                ->join('astrologer_reiki_services', function ($join) use ($request) {
                    $join->on('astrologers.id', '=', 'astrologer_reiki_services.astrologer_id')
                         ->where('astrologer_reiki_services.reiki_service_id', $request->reiki_service_id)
                         ->where('astrologer_reiki_services.is_active', 1);
                })
                ->leftJoin('user_reviews', function ($join) {
                    $join->on('astrologers.id', '=', 'user_reviews.astrologerId')
                        ->where(fn($q) => $q->whereNull('user_reviews.isActive')->orWhere('user_reviews.isActive', 1))
                        ->where(fn($q) => $q->whereNull('user_reviews.isDelete')->orWhere('user_reviews.isDelete', 0));
                })
                ->where('astrologers.isVerified', true)
                ->where('astrologers.isActive', 1)
                ->where('astrologers.isDelete', false);
            \App\Models\AstrologerModel\Astrologer::applyExcludeTestProfiles($astrologersQuery);
            $astrologers = $astrologersQuery->select(
                    'astrologers.id',
                    \Illuminate\Support\Facades\DB::raw("COALESCE(NULLIF(astrologers.displayName, ''), astrologers.name) as name"),
                    'astrologers.displayName',
                    'astrologers.profileImage',
                    'astrologers.allSkill',
                    'astrologers.astrologer_type',
                    'astrologers.languageKnown',
                    'astrologers.experienceInYears',
                    'astrologers.chatStatus',
                    'astrologers.callStatus',
                    'astrologer_reiki_services.price as specific_price',
                    'astrologer_reiki_services.duration as specific_duration',
                    'astrologer_reiki_services.duration_unit',
                    \Illuminate\Support\Facades\DB::raw('AVG(user_reviews.rating) as rating'),
                    \Illuminate\Support\Facades\DB::raw('COUNT(user_reviews.id) as reviews')
                )
                ->groupBy(
                    'astrologers.id',
                    'astrologers.name',
                    'astrologers.displayName',
                    'astrologers.profileImage',
                    'astrologers.allSkill',
                    'astrologers.astrologer_type',
                    'astrologers.languageKnown',
                    'astrologers.experienceInYears',
                    'astrologers.chatStatus',
                    'astrologers.callStatus',
                    'astrologer_reiki_services.price',
                    'astrologer_reiki_services.duration',
                    'astrologer_reiki_services.duration_unit'
                )
                ->orderBy('rating', 'DESC')
                ->get();

            // Enrich each astrologer with readable skill/language names and unified consultation-style fields
            $result = $astrologers->map(function ($astro) use ($reikiService) {
                // Profile image – return full URL
                if (!empty($astro->profileImage) && !str_starts_with($astro->profileImage, 'http')) {
                    $astro->profileImage = asset($astro->profileImage);
                }

                // Resolve skill IDs → names (fallback to astrologer_types if allSkill is empty, matching Consultation)
                $skillNamesStr = '';
                $skillIds = array_filter(array_map('intval', explode(',', $astro->allSkill ?? '')));
                if (!empty($skillIds)) {
                    $skillNames = \Illuminate\Support\Facades\DB::table('skills')
                        ->whereIn('id', $skillIds)
                        ->pluck('name')
                        ->all();
                    $skillNamesStr = implode(', ', $skillNames);
                }
                if ($skillNamesStr === '' && !empty($astro->astrologer_type)) {
                    $typeIds = array_filter(array_map('intval', explode(',', $astro->astrologer_type)));
                    if (!empty($typeIds)) {
                        $typeNames = \Illuminate\Support\Facades\DB::table('astrologer_types')
                            ->whereIn('id', $typeIds)
                            ->pluck('name')
                            ->all();
                        $skillNamesStr = implode(', ', $typeNames);
                    }
                }
                $astro->allSkill = $skillNamesStr;
                $astro->skills = $skillNamesStr;
                $astro->astrologer_type = $skillNamesStr;

                // Resolve language IDs → names
                $langIds = array_filter(array_map('intval', explode(',', $astro->languageKnown ?? '')));
                if (!empty($langIds)) {
                    $langNames = \Illuminate\Support\Facades\DB::table('languages')
                        ->whereIn('id', $langIds)
                        ->pluck('languageName')
                        ->all();
                    $astro->languageKnown = implode(', ', $langNames);
                } else {
                    $astro->languageKnown = '';
                }
                $astro->languages = $astro->languageKnown;

                // Experience fields
                $astro->experience = $astro->experienceInYears;
                $astro->experience_label = $astro->experienceInYears
                    ? $astro->experienceInYears . '+ years'
                    : 'N/A';

                // Specific Duration calculation (convert hours to minutes if needed)
                $durationInMinutes = (int) ($astro->specific_duration ?? 0);
                if (strtolower((string)$astro->duration_unit) == 'hours' || strtolower((string)$astro->duration_unit) == 'hour') {
                    $durationInMinutes = $durationInMinutes * 60;
                }

                $price = (float) ($astro->specific_price ?? 0);
                $gstAmount = round($price * 0.18, 2);
                $totalPayable = round($price + $gstAmount, 2);

                // Unified Consultation + Reiki fields
                $astro->astrologer_id   = $astro->id;
                $astro->profile_image   = $astro->profileImage;
                $astro->reiki_duration  = $durationInMinutes;
                $astro->duration        = $durationInMinutes;
                $astro->reiki_price     = $price;
                $astro->price           = $price;
                $astro->rating          = $astro->reviews > 0 ? round((float)$astro->rating, 1) : 0.0; // no reviews -> 0 (was a fake 5.0)
                $astro->service_details = [
                    'reiki_service_id' => $reikiService->id,
                    'service_name'     => $reikiService->title,
                    'price'            => $price,
                    'gst_percentage'   => 18,
                    'gst_amount'       => $gstAmount,
                    'offer_discount'   => 0,
                    'total_payable'    => $totalPayable,
                    'duration'         => $durationInMinutes,
                    'duration_unit'    => $astro->duration_unit ?? 'minutes',
                ];

                return $astro;
            });

            return response()->json([
                'reiki_service_id'    => $reikiService->id,
                'reiki_service_title' => $reikiService->title,
                'recordList'          => $result,
                'data'                => $result,
                'status'              => 200,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
                'status'  => 500,
            ], 500);
        }
    }
}
