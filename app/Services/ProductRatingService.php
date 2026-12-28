<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Real customer ratings of Astro Shop products. A product without reviews has no entry. */
class ProductRatingService
{
    /** @return array<int, float> product id => average rating, one decimal */
    public static function forProducts($productIds): array
    {
        return self::visible()
            ->whereIn('astromallProductId', collect($productIds)->all())
            ->groupBy('astromallProductId')
            ->selectRaw('astromallProductId, AVG(rating) as average')
            ->pluck('average', 'astromallProductId')
            ->map(fn ($average) => round((float) $average, 1))
            ->all();
    }

    public static function visible()
    {
        return ReviewService::scopeVisible(DB::table('user_reviews'))->whereNotNull('astromallProductId');
    }
}
