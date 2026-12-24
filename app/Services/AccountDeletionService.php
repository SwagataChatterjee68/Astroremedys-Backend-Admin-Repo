<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Session\Session;
use Tymon\JWTAuth\Facades\JWTAuth;

class AccountDeletionService
{
    /**
     * Delete/anonymize an authenticated Customer account while preserving
     * financial, wallet, payment, booking, and legal records.
     */
    public function deleteCustomer(int $userId, ?string $jwtToken = null, bool $clearWebsiteSession = false): array
    {
        $result = DB::transaction(function () use ($userId) {
            $user = DB::table('users')
                ->where('id', $userId)
                ->lockForUpdate()
                ->first();

            if (!$user || (int) ($user->isDelete ?? 0) === 1 || $user->deleted_at !== null) {
                return [
                    'success' => false,
                    'already_deleted' => true,
                    'status' => 404,
                    'message' => 'Account not found or already deleted.',
                ];
            }

            $hasOtherActiveRole = $this->hasOtherActiveRole($userId, 3);
            $now = Carbon::now();

            // Purge customer-only personal data (never touch financial/booking/legal tables)
            $this->deleteWhere('intakeform', 'userId', $userId);
            if ($this->tableExists('kundalis')) {
                if (Schema::hasColumn('kundalis', 'createdBy')) {
                    DB::table('kundalis')->where('createdBy', $userId)->delete();
                }
                if (Schema::hasColumn('kundalis', 'user_id')) {
                    DB::table('kundalis')->where('user_id', $userId)->delete();
                }
            }
            $this->deleteWhere('kundali_matchings', 'createdBy', $userId);
            $this->deleteWhere('order_addresses', 'userId', $userId);
            $this->deleteWhere('user_followers', 'userId', $userId);
            $this->deleteWhere('blockastrologer', 'userId', $userId);

            // AI reading images & rows
            if ($this->tableExists('ai_reading_orders')) {
                $aiOrderCol = Schema::hasColumn('ai_reading_orders', 'user_id') ? 'user_id' : (Schema::hasColumn('ai_reading_orders', 'userId') ? 'userId' : null);
                if ($aiOrderCol !== null) {
                    $readings = DB::table('ai_reading_orders')->where($aiOrderCol, $userId)->get();
                    foreach ($readings as $reading) {
                        foreach (['face_image', 'left_hand_image', 'right_hand_image'] as $imgCol) {
                            if (!empty($reading->{$imgCol})) {
                                $this->safeDeleteLocalFile($reading->{$imgCol});
                            }
                        }
                    }
                    DB::table('ai_reading_orders')->where($aiOrderCol, $userId)->delete();
                }
            }

            // AI chat messages & sessions
            if ($this->tableExists('ai_chat_messages') && Schema::hasColumn('ai_chat_messages', 'user_id')) {
                DB::table('ai_chat_messages')->where('user_id', $userId)->delete();
            }
            if ($this->tableExists('ai_chat_sessions')) {
                $sessionIds = DB::table('ai_chat_sessions')
                    ->where('user_id', $userId)
                    ->pluck('id')
                    ->all();

                if (!empty($sessionIds) && $this->tableExists('ai_chat_messages')) {
                    DB::table('ai_chat_messages')->whereIn('session_id', $sessionIds)->delete();
                }
                DB::table('ai_chat_sessions')->where('user_id', $userId)->delete();
            }

            // Anonymize public/shared communication display names without deleting shared/financial records
            if ($this->tableExists('user_reviews') && Schema::hasColumn('user_reviews', 'user_name')) {
                DB::table('user_reviews')->where('userId', $userId)->update(['user_name' => 'Deleted User']);
            }
            if ($this->tableExists('chats') && Schema::hasColumn('chats', 'senderName')) {
                DB::table('chats')->where('senderId', $userId)->update(['senderName' => 'Deleted User']);
            }

            if ($hasOtherActiveRole) {
                // Dual-role account: remove only Customer role (roleId = 3) and customer-specific birth/address fields
                if ($this->tableExists('user_roles')) {
                    DB::table('user_roles')->where('userId', $userId)->where('roleId', 3)->delete();
                }

                $partialScrub = $this->filterExistingColumns('users', [
                    'birthDate' => null,
                    'birthTime' => null,
                    'birthPlace' => null,
                    'addressLine1' => null,
                    'addressLine2' => null,
                    'location' => null,
                    'pincode' => null,
                    'updated_at' => $now,
                ]);
                if (!empty($partialScrub)) {
                    DB::table('users')->where('id', $userId)->update($partialScrub);
                }
            } else {
                // Single-role customer: scrub PII, invalidate devices/tokens, mark deleted
                $this->purgeAuthAndDeviceTokens($userId);

                if (!empty($user->profile)) {
                    $this->safeDeleteLocalFile($user->profile, 'users', 'profile', $userId);
                }

                $scrub = $this->filterExistingColumns('users', [
                    'name' => 'Deleted User',
                    'email' => null,
                    'contactNo' => null,
                    'profile' => null,
                    'birthDate' => null,
                    'birthTime' => null,
                    'birthPlace' => null,
                    'addressLine1' => null,
                    'addressLine2' => null,
                    'location' => null,
                    'pincode' => null,
                    'gender' => null,
                    'password' => null,
                    'fcm_token' => null,
                    'token' => null,
                    'referral_token' => null,
                    'remember_token' => null,
                    'isDelete' => 1,
                    'deleted_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('users')->where('id', $userId)->update($scrub);
            }

            return [
                'success' => true,
                'already_deleted' => false,
                'dual_role_preserved' => $hasOtherActiveRole,
                'status' => 200,
                'message' => 'Your customer account has been deleted.',
            ];
        });

        if (!empty($result['success'])) {
            $this->invalidateJwt($jwtToken);
            if ($clearWebsiteSession) {
                $this->clearWebsiteSession('token');
            }
        }

        return $result;
    }

    /**
     * Delete/anonymize an authenticated Astrologer account while preserving
     * pending withdrawals, bookings, calls, payouts, and legal records.
     */
    public function deleteAstrologer(int $astrologerId, int $authUserId, ?string $jwtToken = null, bool $clearWebsiteSession = false): array
    {
        $result = DB::transaction(function () use ($astrologerId, $authUserId) {
            $astrologer = DB::table('astrologers')
                ->where('id', $astrologerId)
                ->where('userId', $authUserId)
                ->lockForUpdate()
                ->first();

            if (!$astrologer || (int) ($astrologer->isDelete ?? 0) === 1 || $astrologer->deleted_at !== null) {
                return [
                    'success' => false,
                    'already_deleted' => true,
                    'status' => 404,
                    'message' => 'Astrologer account not found or already deleted.',
                ];
            }

            $now = Carbon::now();

            // Purge non-financial astrologer profile/service data
            $this->deleteWhere('astrologer_availabilities', 'astrologerId', $astrologerId);
            $this->deleteWhere('astrologer_stories', 'astrologerId', $astrologerId);
            $this->deleteWhere('astrologer_assistants', 'astrologerId', $astrologerId);
            $this->deleteWhere('astrologer_pujas', 'astrologer_id', $astrologerId);
            $this->deleteWhere('astrologer_reiki_services', 'astrologer_id', $astrologerId);
            $this->deleteWhere('astrologer_consultation_services', 'astrologer_id', $astrologerId);

            // Safe-delete local profile/KYC files if not shared
            foreach (['profileImage', 'aadhar_card', 'aadhar_card_front', 'aadhar_card_back', 'pan_card', 'certificate'] as $fileCol) {
                if (!empty($astrologer->{$fileCol})) {
                    $this->safeDeleteLocalFile($astrologer->{$fileCol}, 'astrologers', $fileCol, $astrologerId);
                }
            }

            // Scrub astrologer PII and KYC while preserving financial/withdrawal/booking rows
            $astroScrub = $this->filterExistingColumns('astrologers', [
                'name' => 'Deleted Astrologer',
                'displayName' => 'Deleted Astrologer',
                'email' => null,
                'contactNo' => null,
                'whatsappNo' => null,
                'birthDate' => null,
                'address' => null,
                'currentCity' => null,
                'aadharNo' => null,
                'aadhar_card' => null,
                'aadhar_card_front' => null,
                'aadhar_card_back' => null,
                'pancardNo' => null,
                'pan_card' => null,
                'gstNo' => null,
                'certificate' => null,
                'bankName' => null,
                'bankBranch' => null,
                'accountType' => null,
                'accountNumber' => null,
                'accountHolderName' => null,
                'ifscCode' => null,
                'upi' => null,
                'profileImage' => null,
                'other_images' => null,
                'instaProfileLink' => null,
                'facebookProfileLink' => null,
                'linkedInProfileLink' => null,
                'youtubeChannelLink' => null,
                'websiteProfileLink' => null,
                'loginBio' => null,
                'isVerified' => 0,
                'isDelete' => 1,
                'deleted_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('astrologers')->where('id', $astrologerId)->update($astroScrub);

            // Handle linked users record with dual-role protection
            $hasOtherActiveRole = $this->hasOtherActiveRole($authUserId, 2);
            if ($hasOtherActiveRole) {
                if ($this->tableExists('user_roles')) {
                    DB::table('user_roles')->where('userId', $authUserId)->where('roleId', 2)->delete();
                }
            } else {
                $user = DB::table('users')->where('id', $authUserId)->lockForUpdate()->first();
                if ($user && (int) ($user->isDelete ?? 0) === 0 && $user->deleted_at === null) {
                    $this->purgeAuthAndDeviceTokens($authUserId);

                    if (!empty($user->profile)) {
                        $this->safeDeleteLocalFile($user->profile, 'users', 'profile', $authUserId);
                    }

                    $userScrub = $this->filterExistingColumns('users', [
                        'name' => 'Deleted Astrologer',
                        'email' => null,
                        'contactNo' => null,
                        'profile' => null,
                        'password' => null,
                        'fcm_token' => null,
                        'token' => null,
                        'remember_token' => null,
                        'isDelete' => 1,
                        'deleted_at' => $now,
                        'updated_at' => $now,
                    ]);
                    DB::table('users')->where('id', $authUserId)->update($userScrub);
                }
            }

            return [
                'success' => true,
                'already_deleted' => false,
                'dual_role_preserved' => $hasOtherActiveRole,
                'status' => 200,
                'message' => 'Your astrologer account has been deleted.',
            ];
        });

        if (!empty($result['success'])) {
            $this->invalidateJwt($jwtToken);
            if ($clearWebsiteSession) {
                $this->clearWebsiteSession('astrotoken');
            }
        }

        return $result;
    }

    private function hasOtherActiveRole(int $userId, int $deletingRoleId): bool
    {
        if ($this->tableExists('user_roles')) {
            $otherRoleExists = DB::table('user_roles')
                ->where('userId', $userId)
                ->where('roleId', '!=', $deletingRoleId)
                ->exists();

            if ($otherRoleExists) {
                return true;
            }
        }

        if ($deletingRoleId === 3 && $this->tableExists('astrologers')) {
            return DB::table('astrologers')
                ->where('userId', $userId)
                ->where('isDelete', 0)
                ->whereNull('deleted_at')
                ->exists();
        }

        return false;
    }

    private function purgeAuthAndDeviceTokens(int $userId): void
    {
        $this->deleteWhere('user_device_details', 'userId', $userId);
        $this->deleteWhere('sessiontoken', 'userId', $userId);

        if ($this->tableExists('personal_access_tokens') && Schema::hasColumn('personal_access_tokens', 'tokenable_id')) {
            DB::table('personal_access_tokens')->where('tokenable_id', $userId)->delete();
        }
    }

    private function invalidateJwt(?string $jwtToken): void
    {
        if (!empty($jwtToken)) {
            try {
                JWTAuth::setToken($jwtToken)->invalidate(true);
            } catch (\Throwable $e) {
                // Token may already be expired or blacklisted
            }
        }

        try {
            if (Auth::guard('api')->check()) {
                Auth::guard('api')->logout();
            }
        } catch (\Throwable $e) {
            // Ignore guard logout errors
        }
    }

    private function clearWebsiteSession(string $sessionKey): void
    {
        try {
            $session = new Session();
            $session->remove($sessionKey);
            $session->save();
        } catch (\Throwable $e) {
            // Ignore CLI/non-session contexts
        }
    }

    private function tableExists(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function deleteWhere(string $table, string $column, int $value): void
    {
        if ($this->tableExists($table) && Schema::hasColumn($table, $column)) {
            DB::table($table)->where($column, $value)->delete();
        }
    }

    private function filterExistingColumns(string $table, array $values): array
    {
        if (!$this->tableExists($table)) {
            return [];
        }
        $columns = array_flip(Schema::getColumnListing($table));
        return array_intersect_key($values, $columns);
    }

    private function safeDeleteLocalFile(string $relativePath, ?string $table = null, ?string $column = null, ?int $excludeId = null): void
    {
        $clean = ltrim($relativePath, '/');
        if ($clean === '' || str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return;
        }

        if ($table && $column && $excludeId !== null && $this->tableExists($table) && Schema::hasColumn($table, $column)) {
            $shared = DB::table($table)
                ->where('id', '!=', $excludeId)
                ->where($column, $relativePath)
                ->exists();
            if ($shared) {
                return;
            }
        }

        $fullPath = public_path($clean);
        if (is_string($fullPath) && is_file($fullPath) && str_starts_with(realpath($fullPath) ?: '', realpath(public_path('storage')) ?: public_path('storage'))) {
            @unlink($fullPath);
        }
        if (\App\Helpers\MediaStorage::key($clean) !== null) {
            \App\Helpers\MediaStorage::delete($clean);
        }
    }
}

