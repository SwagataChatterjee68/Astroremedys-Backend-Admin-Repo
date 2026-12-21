<?php

namespace App\Http\Middleware;

use App\Models\UserModel\Kundali;
use Closure;
use Illuminate\Http\Request;

class EnsureKundaliOwnership
{
    public function handle(Request $request, Closure $next)
    {
        $auth = resolveUserAndToken($request);
        $user = $auth['user'] ?? null;

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
        }

        $kundaliId = $request->route('id')
            ?? $request->input('id')
            ?? $request->input('kundali_id')
            ?? $request->input('kundaliId');

        if ($kundaliId) {
            $kundali = Kundali::query()
                ->whereKey($kundaliId)
                ->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->orWhere('createdBy', $user->id);
                })
                ->first();

            if (!$kundali) {
                return response()->json(['message' => 'Kundali not found', 'status' => 404], 404);
            }
        }

        // A selected Kundali ID is authoritative and is checked above. Some
        // mobile clients also send a legacy userId alongside it; do not reject
        // an owned Kundali because that redundant value is stale.
        if (!$kundaliId
            && $request->filled('userId')
            && (string) $request->input('userId') !== (string) $user->id
        ) {
            return response()->json(['message' => 'Forbidden', 'status' => 403], 403);
        }

        return $next($request);
    }
}
