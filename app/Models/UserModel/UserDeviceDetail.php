<?php

namespace App\Models\UserModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserDeviceDetail extends Model
{
    use HasFactory;
    protected $table = 'user_device_details';
    protected $fillable = [
        'userId',
        'appId',
        'deviceId',
        'fcmToken',
        'deviceLocation',
        'deviceManufacturer',
        'deviceModel',
        'appVersion',
        'subscription_id',
        'subscription_id_web'
    ];

    protected static function booted()
    {
        // FCMService marks rows inactive when FCM reports their token UNREGISTERED.
        // A freshly registered token makes the device reachable again.
        static::saving(function (self $device) {
            if ($device->isDirty('fcmToken') && !empty($device->fcmToken)) {
                $device->isActive = 1;
            }
        });
    }
}
