<?php

namespace App\Services;

use App\Models\Puja;

/**
 * What a puja booking costs. Decided here: an amount sent by a client is never trusted.
 */
class PujaPriceService
{
    /** The astrologer a request books, in the order PlacePujaOrder reads it. */
    public static function astrologerId($req): int
    {
        return (int) ($req['astrologer_id'] ?? $req['astrologerId'] ?? $req['astrologerID'] ?? $req['astro_id'] ?? $req['pandit_id'] ?? 0);
    }

    /** Price in INR of a puja booked without a package. */
    public static function price(int $pujaId, int $astrologerId, int $userId): array
    {
        return app(PromoCodeService::class)->resolveServerAmount('puja', $userId, [
            'puja_id' => $pujaId,
            'astrologer_id' => $astrologerId,
        ]);
    }

    /** A puja is only sold with its own packages, never with a cheaper one of another puja. */
    public static function packageBelongsToPuja(int $pujaId, int $packageId): bool
    {
        $packages = Puja::where('id', $pujaId)->first()?->package_id;

        return in_array($packageId, array_map('intval', (array) $packages), true);
    }
}
