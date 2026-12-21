<?php

namespace App\Services;

use App\Models\UserModel\UserDeviceDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Single place that stores a device's FCM token / OneSignal subscription id against a user.
 *
 * - Updates the user's existing user_device_details row (no duplicate rows per login).
 * - A token (or OneSignal subscription id) belongs to exactly one user: when it is registered
 *   for this user it is cleared from every other row, so a previous account on the same
 *   device stops receiving notifications. Rows are never deleted.
 * - Empty values never overwrite a stored token (logout is the only path that clears it).
 * - isActive is re-enabled by the UserDeviceDetail saving hook when a new token is stored.
 */
class DeviceTokenService
{
    private const FIELDS = ['appId', 'deviceId', 'deviceLocation', 'deviceManufacturer', 'deviceModel', 'appVersion'];

    /**
     * @param int|string $userId  Authenticated user's id (never a client-supplied id).
     * @param array      $details userDeviceDetails payload from the app.
     */
    public static function register($userId, array $details): ?UserDeviceDetail
    {
        if (empty($userId)) {
            return null;
        }

        $fcmToken = self::clean($details['fcmToken'] ?? null);
        $subscriptionId = self::clean($details['subscription_id'] ?? null);
        $deviceId = self::clean($details['deviceId'] ?? null);

        return DB::transaction(function () use ($userId, $details, $fcmToken, $subscriptionId, $deviceId) {
            $rows = UserDeviceDetail::where('userId', $userId)->orderByDesc('updated_at')->orderByDesc('id')->lockForUpdate()->get();

            $device = ($deviceId !== null ? $rows->firstWhere('deviceId', $deviceId) : null) ?? $rows->first()
                ?? new UserDeviceDetail(['userId' => $userId]);

            foreach (self::FIELDS as $field) {
                if (array_key_exists($field, $details) && self::clean($details[$field]) !== null) {
                    $device->{$field} = $details[$field];
                }
            }
            if ($fcmToken !== null) {
                $device->fcmToken = $fcmToken;
            }
            if ($subscriptionId !== null) {
                $device->subscription_id = $subscriptionId;
            }
            $device->touch(); // persists, and bumps updated_at so this row is the user's latest device

            $movedFcm = $fcmToken === null ? 0 : DB::table('user_device_details')
                ->where('fcmToken', $fcmToken)->where('id', '!=', $device->id)
                ->update(['fcmToken' => null]);

            $movedSub = $subscriptionId === null ? 0 : DB::table('user_device_details')
                ->where('subscription_id', $subscriptionId)->where('id', '!=', $device->id)
                ->update(['subscription_id' => null]);

            if ($movedFcm || $movedSub) {
                Log::info('Device token ownership moved to latest user', [
                    'userId' => $userId,
                    'device_row' => $device->id,
                    'fcm_rows_cleared' => $movedFcm,
                    'onesignal_rows_cleared' => $movedSub,
                    'token_ref' => $fcmToken ? 'sha256:' . substr(hash('sha256', $fcmToken), 0, 12) : null,
                ]);
            }

            return $device;
        });
    }

    private static function clean($value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }
        $value = trim((string) $value);
        return ($value === '' || strtolower($value) === 'null') ? null : $value;
    }
}
