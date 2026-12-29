<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Panchang shown on the customer and astrologer website pages. */
class PanchangPageService
{
    private const DELHI = ['lat' => 28.6139, 'lon' => 77.2090, 'timezone' => 'Asia/Kolkata'];

    /** The provider's answer, or [] when it is unavailable (the pages then show "No Panchang Found"). */
    public function forRequest(Request $request): array
    {
        [$lat, $lon, $tz] = $this->place($request);
        $now = Carbon::now($tz);
        $date = $this->date($request->input('panchangDate')) ?? $now;
        $offset = $now->getOffset() / 3600;

        $key = 'panchang_page_' . md5(implode('|', [round($lat, 2), round($lon, 2), $offset, $date->format('Y-m-d'), $now->format('H')]));
        $data = Cache::get($key);
        if (!is_array($data)) {
            $data = (new JyotishamApiService())->panchang($date->format('d/m/Y'), $now->format('H:i'), $lat, $lon, $offset);
            $ok = !empty($data['response']['tithi']['name']);
            $data = $ok ? $data : [];
            // A failure is remembered briefly so a service that is down is not called for every visitor
            Cache::put($key, $data, $ok ? now()->addHours(3) : now()->addMinutes(2));
        }

        return $data;
    }

    /** null when the address holds no usable date */
    public function date($value): ?Carbon
    {
        $time = is_string($value) && $value !== '' ? strtotime($value) : false;

        return $time === false ? null : Carbon::createFromTimestamp($time, config('app.timezone'));
    }

    /** @return array{0: float, 1: float, 2: string} latitude, longitude, timezone name or offset */
    private function place(Request $request): array
    {
        $lat = $request->input('latitude');
        $lon = $request->input('longitude');
        if (is_numeric($lat) && is_numeric($lon) && abs($lat) <= 90 && abs($lon) <= 180) {
            return [(float) $lat, (float) $lon, $this->timezone($request->input('timezone'))];
        }

        $place = $this->placeOfVisitor((string) $request->ip());

        return [(float) $place['lat'], (float) $place['lon'], $this->timezone($place['timezone'])];
    }

    /** Accepts "Asia/Kolkata" or an offset in hours such as 5.5 */
    private function timezone($value): string
    {
        if (is_numeric($value) && abs($value) <= 14) {
            $minutes = (int) round(abs($value) * 60);
            $value = sprintf('%s%02d:%02d', $value < 0 ? '-' : '+', intdiv($minutes, 60), $minutes % 60);
        }
        try {
            return (new \DateTimeZone((string) $value))->getName();
        } catch (\Exception $e) {
            return self::DELHI['timezone'];
        }
    }

    private function placeOfVisitor(string $ip): array
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return self::DELHI;
        }
        $place = Cache::get('ip_place_' . $ip);
        if (is_array($place)) {
            return $place;
        }

        $found = null;
        try {
            $found = Http::timeout(3)->get("http://ip-api.com/json/{$ip}")->json();
        } catch (\Exception $e) {
            // The page works without it
        }
        $ok = is_array($found) && isset($found['lat'], $found['lon'], $found['timezone']);
        $place = $ok ? array_intersect_key($found, self::DELHI) : self::DELHI;
        Cache::put('ip_place_' . $ip, $place, $ok ? now()->addDay() : now()->addMinutes(10));

        return $place;
    }
}
