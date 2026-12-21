<?php

namespace App\Support;

use App\Models\UserModel\User;
use Illuminate\Support\Facades\DB;

class PhoneAccountLookup
{
    /**
     * Find an active customer (roleId = 3) account by mobile number.
     * Does not return astrologer-only accounts so both roles can share a number.
     */
    public static function findCustomerByContactNo(string $contactNo): ?User
    {
        $contactNo = PhoneNumberNormalizer::normalizeForLookup($contactNo);
        if ($contactNo === '') {
            return null;
        }

        return User::query()
            ->join('user_roles', 'users.id', '=', 'user_roles.userId')
            ->where('users.contactNo', $contactNo)
            ->where('user_roles.roleId', 3)
            ->where('users.isDelete', 0)
            ->whereNull('users.deleted_at')
            ->select('users.*')
            ->orderBy('users.id', 'asc')
            ->first();
    }

    /**
     * Check whether an active customer (roleId = 3) already uses this mobile number.
     */
    public static function customerContactExists(string $contactNo, ?int $ignoreUserId = null): bool
    {
        $contactNo = PhoneNumberNormalizer::normalizeForLookup($contactNo);
        if ($contactNo === '') {
            return false;
        }

        $query = DB::table('users')
            ->join('user_roles', 'users.id', '=', 'user_roles.userId')
            ->where('users.contactNo', $contactNo)
            ->where('user_roles.roleId', 3)
            ->where('users.isDelete', 0)
            ->whereNull('users.deleted_at');

        if ($ignoreUserId !== null) {
            $query->where('users.id', '!=', $ignoreUserId);
        }

        return $query->exists();
    }

    /**
     * Check whether an active astrologer (astrologers table or roleId = 2) already uses this mobile number.
     */
    public static function astrologerContactExists(string $contactNo, ?int $ignoreUserId = null): bool
    {
        $contactNo = PhoneNumberNormalizer::normalizeForLookup($contactNo);
        if ($contactNo === '') {
            return false;
        }

        $astroQuery = DB::table('astrologers')
            ->where('contactNo', $contactNo)
            ->where('isDelete', 0)
            ->whereNull('deleted_at');

        if ($ignoreUserId !== null) {
            $astroQuery->where('userId', '!=', $ignoreUserId);
        }

        if ($astroQuery->exists()) {
            return true;
        }

        $userQuery = DB::table('users')
            ->join('user_roles', 'users.id', '=', 'user_roles.userId')
            ->where('users.contactNo', $contactNo)
            ->where('user_roles.roleId', 2)
            ->where('users.isDelete', 0)
            ->whereNull('users.deleted_at');

        if ($ignoreUserId !== null) {
            $userQuery->where('users.id', '!=', $ignoreUserId);
        }

        return $userQuery->exists();
    }
}

