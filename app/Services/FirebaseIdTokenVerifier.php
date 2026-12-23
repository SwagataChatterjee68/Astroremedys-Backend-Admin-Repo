<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;

/**
 * Verifies Firebase Authentication ID tokens issued to the website's Google sign-in
 * (Firebase project from the service account file, currently astroremedys-88e04).
 *
 * kreait verifies the signature against Google's public keys, the expiry/issued-at times,
 * the issuer (securetoken.google.com/<project>) and the audience (<project>).
 * We additionally require: audience == our project, a verified email, and the Google provider.
 * Never logs the token or the email.
 */
class FirebaseIdTokenVerifier
{
    /** @return array{email: string, uid: string}|null */
    public static function verify(?string $idToken): ?array
    {
        if (!is_string($idToken) || trim($idToken) === '') {
            return null;
        }

        try {
            $credentials = FirebaseCredentials::fromConfig();
            if (!$credentials) {
                $path = config('services.firebase.fcm_credentials') ?: storage_path('firebase-service-account.json');
                $credentials = json_decode((string) file_get_contents($path), true);
            }
            $projectId = $credentials['project_id'] ?? null;
            if (!$projectId) {
                Log::error('Firebase ID token check: project id unavailable');
                return null;
            }

            $auth = (new Factory())->withServiceAccount($credentials)->createAuth();
            $claims = $auth->verifyIdToken($idToken)->claims();

            $aud = $claims->get('aud');
            $audiences = is_array($aud) ? $aud : [$aud];
            $firebase = (array) $claims->get('firebase', []);
            $email = strtolower(trim((string) $claims->get('email', '')));

            if (!in_array($projectId, $audiences, true)) {
                return self::reject('audience');
            }
            if ($claims->get('email_verified') !== true || $email === '') {
                return self::reject('email_not_verified');
            }
            if (($firebase['sign_in_provider'] ?? null) !== 'google.com') {
                return self::reject('provider');
            }

            return ['email' => $email, 'uid' => (string) $claims->get('sub')];
        } catch (\Throwable $e) {
            return self::reject(class_basename($e));
        }
    }

    private static function reject(string $reason): ?array
    {
        Log::warning('Firebase ID token rejected', ['reason' => $reason]);
        return null;
    }
}
