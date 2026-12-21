<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

/**
 * Concurrency lock for astrologer profile uniqueness checks (contact, email, PAN, Aadhaar, UPI).
 * Uses Redis SET NX EX in production and falls back cleanly to MySQL GET_LOCK when Redis is unavailable.
 */
class ProfileUniquenessLock
{
    public static function withLock(string $scope, callable $callback, int $ttlSeconds = 10)
    {
        $key = 'profile_uniq_lock:' . sha1($scope);
        $token = Str::uuid()->toString();
        $acquiredVia = null;

        try {
            $ok = (bool) Redis::connection('default')->set($key, $token, 'EX', $ttlSeconds, 'NX');
            if ($ok) {
                $acquiredVia = 'redis';
            } else {
                throw new \RuntimeException('Concurrent profile update in progress. Please retry.');
            }
        } catch (\Throwable $e) {
            if ($e instanceof \RuntimeException && $e->getMessage() === 'Concurrent profile update in progress. Please retry.') {
                throw $e;
            }
            // Redis unavailable (e.g., local/staging without Redis): fallback to MySQL GET_LOCK if supported
            if (DB::connection()->getDriverName() === 'mysql') {
                $lockName = 'prof_uniq_' . substr(sha1($scope), 0, 40);
                $res = DB::select('SELECT GET_LOCK(?, 5) as acquired', [$lockName]);
                if (empty($res) || (int) ($res[0]->acquired ?? 0) !== 1) {
                    throw new \RuntimeException('Concurrent profile update in progress. Please retry.');
                }
                $acquiredVia = 'mysql:' . $lockName;
            }
        }

        try {
            return $callback();
        } finally {
            if ($acquiredVia === 'redis') {
                try {
                    $lua = "if redis.call('get', KEYS[1]) == ARGV[1] then return redis.call('del', KEYS[1]) else return 0 end";
                    Redis::connection('default')->eval($lua, 1, $key, $token);
                } catch (\Throwable $e) {
                    // TTL guarantees automatic expiry
                }
            } elseif (is_string($acquiredVia) && str_starts_with($acquiredVia, 'mysql:')) {
                try {
                    DB::select('SELECT RELEASE_LOCK(?)', [substr($acquiredVia, 6)]);
                } catch (\Throwable $e) {
                    // Connection-scoped lock
                }
            }
        }
    }
}
