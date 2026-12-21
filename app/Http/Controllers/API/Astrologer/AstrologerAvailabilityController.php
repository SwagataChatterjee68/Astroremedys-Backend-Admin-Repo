<?php

namespace App\Http\Controllers\API\Astrologer;

use App\Http\Controllers\Controller;
use App\Models\AstrologerModel\AstrologerAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
class AstrologerAvailabilityController extends Controller
{
    //Add a astrologer available time
    public function addAstrologerAvailable(Request $req)
    {
        try {
            //Get a user id
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }

            $data = $req->only(
                'astrologerId',
                'fromTime',
                'toTime',
                'day',
            );

            //Validate the data
            $validator = Validator::make($data, [
                'astrologerId' => 'required',
            ]);

            //Send failed response if request is not valid
            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }

            //Add a available time of astrologer
            for ($i = 0; $i < 2; $i++) {
                $astrologerAvailability = AstrologerAvailability::create([
                    'astrologerId' => $req->astrologerId,
                    'fromTime' => $req->fromTime,
                    'toTime' => $req->toTime,
                    'day' => $req->day,
                    'createdBy' => $id,
                    'modifiedBy' => $id,
                ]);
            }

            return response()->json([
                'message' => 'Astrologer available time add sucessfully',
                'recordList' => $astrologerAvailability,
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function addAstrologerAvailability(Request $req)
    {
        try {
            $actorId = Auth::guard('api')->check() ? Auth::guard('api')->id() : null;
            if (!$actorId && function_exists('resolveUserAndToken')) {
                $resolved = resolveUserAndToken($req);
                $actorId = !empty($resolved['user']) ? $resolved['user']->id : null;
            }

            $astroId = $req->astrologerId ?? $req->astrologer_id;
            if (!$astroId && $actorId) {
                $astroId = DB::table('astrologers')->where('userId', $actorId)->value('id');
            }

            if (!$astroId) {
                return response()->json(['error' => 'astrologerId is required.', 'status' => 400], 400);
            }

            $availabilityData = $req->astrologerAvailability ?? $req->availability ?? $req->weeklySchedule;
            $applyDefault = $req->boolean('apply_default_schedule') || $req->boolean('apply_default');

            $schedule = AstrologerAvailability::syncSchedule($astroId, $availabilityData, $actorId ?: $astroId, $applyDefault);

            return response()->json([
                'message' => 'Astrologer availability added successfully',
                'recordList' => $schedule,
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

    public function updateAstrologerAvailability(Request $req)
    {
        try {
            $actorId = Auth::guard('api')->check() ? Auth::guard('api')->id() : null;
            if (!$actorId && function_exists('resolveUserAndToken')) {
                $resolved = resolveUserAndToken($req);
                $actorId = !empty($resolved['user']) ? $resolved['user']->id : null;
            }

            $astroId = $req->astrologerId ?? $req->astrologer_id;
            if (!$astroId && $actorId) {
                $astroId = DB::table('astrologers')->where('userId', $actorId)->value('id');
            }

            if (!$astroId) {
                return response()->json(['error' => 'astrologerId is required.', 'status' => 400], 400);
            }

            $availabilityData = $req->astrologerAvailability ?? $req->availability ?? $req->weeklySchedule;
            $applyDefault = $req->boolean('apply_default_schedule') || $req->boolean('apply_default');

            $schedule = AstrologerAvailability::syncSchedule($astroId, $availabilityData, $actorId ?: $astroId, $applyDefault);

            return response()->json([
                'message' => 'Astrologer availability updated successfully',
                'recordList' => $schedule,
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

    public function getAstrologerAvailability(Request $req)
    {
        try {
            $actorId = Auth::guard('api')->check() ? Auth::guard('api')->id() : null;
            if (!$actorId && function_exists('resolveUserAndToken')) {
                $resolved = resolveUserAndToken($req);
                $actorId = !empty($resolved['user']) ? $resolved['user']->id : null;
            }

            $astroId = $req->astrologerId ?? $req->astrologer_id;
            if (!$astroId && $actorId) {
                $astroId = DB::table('astrologers')->where('userId', $actorId)->value('id');
            }

            if (!$astroId) {
                return response()->json([
                    'error' => ['astrologerId' => ['The astrologerId field is required.']],
                    'status' => 400,
                ], 400);
            }

            $working = AstrologerAvailability::getWeekSchedule($astroId);

            return response()->json([
                'recordList' => $working,
                'status' => 200,
                'message' => 'Astrologer availability retrieved successfully',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }
}
