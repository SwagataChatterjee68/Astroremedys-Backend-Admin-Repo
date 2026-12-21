<?php

namespace App\Http\Controllers\API\Astrologer;

use App\Http\Controllers\Controller;
use App\Models\AstrologerType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AstrologerTypeController extends Controller
{
    // Get all astrologer types
    public function getAstrologerType(Request $req)
    {
        try {
            $formatImageUrl = function ($path) {
                if (empty($path)) return null;
                if (preg_match('/^https?:\/\//', $path)) {
                    return $path;
                }
                return asset($path);
            };

            $astrologerType = AstrologerType::query()->where('isActive', 1);
            if ($s = $req->input('s')) {
                $astrologerType->where('name', 'LIKE', "%{$s}%");
            }
            // If consultation=1 is passed, return only types marked for consultation section
            if ($req->input('consultation') == 1) {
                $astrologerType->where('show_in_consultation', 1);
            }
            $typeCount = $astrologerType->count();
            $astrologerType->orderBy('id', 'ASC');
            
            // Remove pagination logic so that all types are always returned 
            // for the registration and edit profile dropdowns.
            
            $recordList = $astrologerType->get()->map(function ($item) use ($formatImageUrl) {
                $item->image = $formatImageUrl($item->image);
                return $item;
            });
            
            return response()->json([
                'recordList' => $recordList,
                'status' => 200,
                'totalRecords' => $typeCount,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    // Add new astrologer type
    public function addAstrologerType(Request $req)
    {
        try {
            $validator = Validator::make($req->all(), [
                'name' => 'required|unique:astrologer_types,name',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }

            $astrologerType = AstrologerType::create([
                'name' => $req->name,
                'isActive' => $req->isActive ?? true,
            ]);

            return response()->json([
                'message' => 'Astrologer type added successfully',
                'recordList' => $astrologerType,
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

    // Update astrologer type
    public function updateAstrologerType(Request $req)
    {
        try {
            $validator = Validator::make($req->all(), [
                'id' => 'required|exists:astrologer_types,id',
                'name' => 'required|unique:astrologer_types,name,' . $req->id,
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }

            $astrologerType = AstrologerType::find($req->id);
            $astrologerType->update([
                'name' => $req->name,
                'isActive' => $req->isActive ?? $astrologerType->isActive,
            ]);

            return response()->json([
                'message' => 'Astrologer type updated successfully',
                'recordList' => $astrologerType,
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
}
