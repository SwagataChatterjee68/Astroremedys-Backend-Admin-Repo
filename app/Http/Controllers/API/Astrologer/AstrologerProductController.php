<?php

namespace App\Http\Controllers\API\Astrologer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AstrologerProductController extends Controller
{
    public function getAstrologerForProduct(Request $request)
    {
        try {
            $query = DB::table('astrologers')
                ->where('status', 1)
                ->select('id', 'name', 'charge', 'profile_image', 'category');

            if ($request->category) {
                $query->where('category', $request->category);
            }

            $astrologers = $query->get();

            return response()->json([
                'status' => 200,
                'message' => 'Astrologers fetched successfully.',
                'recordList' => $astrologers,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
