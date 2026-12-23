<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Firebase service account supplied through the FIREBASE_CREDENTIALS_JSON environment variable
 * (raw JSON or base64 of it), for hosts such as DigitalOcean App Platform where the ignored
 * storage/firebase-service-account.json file is not deployed. Never logs the contents.
 */
class FirebaseCredentials
{
    public static function fromConfig(): ?array
    {
        $value = config('services.firebase.fcm_credentials_json');
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);
        $json = str_starts_with($value, '{') ? $value : (string) base64_decode($value, true);
        $account = json_decode($json, true);

        if (!is_array($account) || empty($account['client_email']) || empty($account['private_key']) || empty($account['project_id'])) {
            Log::error('Firebase: FIREBASE_CREDENTIALS_JSON is set but is not a valid service account');
            return null;
        }

        return $account;
    }
}
