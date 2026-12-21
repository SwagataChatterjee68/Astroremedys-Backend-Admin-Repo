<?php

namespace App\Models\AstrologerModel;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AstrologerAvailability extends Model
{
    use HasFactory;

    protected $table = 'astrologer_availabilities';

    protected $fillable = [
        'astrologerId',
        'fromTime',
        'toTime',
        'day',
        'isActive',
        'isDelete',
        'createdBy',
        'modifiedBy'
    ];

    public static $dayNames = [
        'Sunday',
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday'
    ];

    /**
     * Standardizes any input time string into 12-hour ('h:i A') or 24-hour ('H:i') format.
     */
    public static function normalizeTime($timeStr, $format = 'h:i A')
    {
        if (empty($timeStr)) {
            return null;
        }
        $trimmed = trim((string)$timeStr);
        if ($trimmed === '') {
            return null;
        }
        try {
            return Carbon::parse($trimmed)->format($format);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Retrieves the clean weekly schedule (all 7 days) for an astrologer.
     */
    public static function getWeekSchedule($astrologerId)
    {
        $records = DB::table('astrologer_availabilities')
            ->where('astrologerId', $astrologerId)
            ->where(function ($q) {
                $q->where('isActive', 1)->orWhereNull('isActive');
            })
            ->where(function ($q) {
                $q->whereNull('isDelete')->orWhere('isDelete', 0);
            })
            ->whereNotNull('fromTime')
            ->whereNotNull('toTime')
            ->where('fromTime', '!=', '')
            ->where('toTime', '!=', '')
            ->get();

        $schedule = [];
        foreach (self::$dayNames as $dayName) {
            $daySlots = $records->filter(function ($item) use ($dayName) {
                return strcasecmp($item->day, $dayName) === 0;
            });

            $timeList = [];
            foreach ($daySlots as $slot) {
                $from12 = self::normalizeTime($slot->fromTime, 'h:i A');
                $to12 = self::normalizeTime($slot->toTime, 'h:i A');
                $from24 = self::normalizeTime($slot->fromTime, 'H:i');
                $to24 = self::normalizeTime($slot->toTime, 'H:i');

                if ($from12 && $to12) {
                    $timeList[] = [
                        'fromTime' => $from12,
                        'toTime' => $to12,
                        'fromTime24' => $from24,
                        'toTime24' => $to24,
                    ];
                }
            }

            $schedule[] = [
                'day' => $dayName,
                'time' => $timeList,
                'is_working' => count($timeList) > 0,
            ];
        }

        return $schedule;
    }

    /**
     * Saves or updates weekly availability for an astrologer.
     * Supports:
     * - Nested array: [ ['day' => 'Sunday', 'time' => [ ['fromTime' => '10:00', 'toTime' => '19:00'] ] ], ... ]
     * - Flat array: [ ['day' => 'Sunday', 'fromTime' => '10:00', 'toTime' => '19:00'], ... ]
     * - JSON string of either
     * - Default apply: if $applyDefault is true, sets 10:00 AM - 07:00 PM for all 7 days
     */
    public static function syncSchedule($astrologerId, $availabilityData = null, $actorId = null, $applyDefault = false)
    {
        if (empty($astrologerId)) {
            return [];
        }

        $actorId = $actorId ?: $astrologerId;

        // If JSON string, decode
        if (is_string($availabilityData)) {
            $decoded = json_decode($availabilityData, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $availabilityData = $decoded;
            }
        }

        // Check if applying default 10 AM - 7 PM schedule
        if ($applyDefault || (is_array($availabilityData) && !empty($availabilityData['apply_default_schedule']))) {
            $availabilityData = [];
            foreach (self::$dayNames as $dName) {
                $availabilityData[] = [
                    'day' => $dName,
                    'time' => [
                        ['fromTime' => '10:00 AM', 'toTime' => '07:00 PM']
                    ]
                ];
            }
        }

        if (!is_array($availabilityData)) {
            return self::getWeekSchedule($astrologerId);
        }

        // Delete existing availability for this astrologer
        DB::table('astrologer_availabilities')->where('astrologerId', $astrologerId)->delete();

        foreach ($availabilityData as $entry) {
            $dayName = $entry['day'] ?? null;
            if (!$dayName) {
                continue;
            }

            // Standardize day name
            $matchedDay = null;
            foreach (self::$dayNames as $standardDay) {
                if (strcasecmp($standardDay, $dayName) === 0) {
                    $matchedDay = $standardDay;
                    break;
                }
            }
            if (!$matchedDay) {
                $matchedDay = ucfirst(strtolower($dayName));
            }

            // Extract shifts
            $shifts = [];
            if (!empty($entry['time']) && is_array($entry['time'])) {
                $shifts = $entry['time'];
            } elseif (!empty($entry['fromTime']) && !empty($entry['toTime'])) {
                $shifts = [['fromTime' => $entry['fromTime'], 'toTime' => $entry['toTime']]];
            }

            foreach ($shifts as $slot) {
                $from = self::normalizeTime($slot['fromTime'] ?? '', 'h:i A');
                $to = self::normalizeTime($slot['toTime'] ?? '', 'h:i A');

                if ($from && $to) {
                    self::create([
                        'astrologerId' => $astrologerId,
                        'day' => $matchedDay,
                        'fromTime' => $from,
                        'toTime' => $to,
                        'isActive' => 1,
                        'isDelete' => 0,
                        'createdBy' => $actorId,
                        'modifiedBy' => $actorId,
                    ]);
                }
            }
        }

        return self::getWeekSchedule($astrologerId);
    }
}
