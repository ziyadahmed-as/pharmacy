<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Shared login rate-limiter helper so failed-attempt throttling (default 5 attempts)
 * and activation cleanup stay synchronized across login and user administration.
 */
final class LoginThrottle
{
    public const DECAY_SECONDS = 300;

    public static function maxAttempts(): int
    {
        return max(1, (int) setting('security.max_failed_logins', 5));
    }

    public static function key(string $identifier, string $ip): string
    {
        return 'login:'.strtolower(trim($identifier)).'|'.$ip;
    }

    public static function tooManyAttempts(string $identifier, string $ip): bool
    {
        return RateLimiter::tooManyAttempts(self::key($identifier, $ip), self::maxAttempts());
    }

    public static function availableIn(string $identifier, string $ip): int
    {
        return RateLimiter::availableIn(self::key($identifier, $ip));
    }

    public static function hit(string $identifier, string $ip, int $decaySeconds = self::DECAY_SECONDS): void
    {
        $normalized = strtolower(trim($identifier));
        $key = self::key($normalized, $ip);
        RateLimiter::hit($key, $decaySeconds);

        if ($normalized !== '') {
            $cacheKey = self::trackerKey($normalized);
            $keys = Cache::get($cacheKey, []);
            if (! in_array($key, $keys, true)) {
                $keys[] = $key;
                Cache::put($cacheKey, $keys, now()->addSeconds($decaySeconds * 2));
            }
        }
    }

    public static function clear(string $identifier, string $ip): void
    {
        RateLimiter::clear(self::key($identifier, $ip));
    }

    public static function clearForUser(User $user): void
    {
        $identifiers = array_filter([
            strtolower(trim((string) $user->username)),
            $user->email ? strtolower(trim((string) $user->email)) : null,
        ]);

        $ip = (string) (request()?->ip() ?? '127.0.0.1');

        foreach ($identifiers as $id) {
            RateLimiter::clear(self::key($id, $ip));
            RateLimiter::clear(self::key($id, '127.0.0.1'));

            $cacheKey = self::trackerKey($id);
            $keys = Cache::pull($cacheKey, []);
            if (is_array($keys)) {
                foreach ($keys as $key) {
                    if (is_string($key) && $key !== '') {
                        RateLimiter::clear($key);
                    }
                }
            }
        }
    }

    private static function trackerKey(string $normalizedIdentifier): string
    {
        return 'login_rate_keys:'.sha1($normalizedIdentifier);
    }
}
