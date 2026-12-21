<?php

namespace App\Services;

/**
 * Slows password guessing: 5 failed logins for one email from one IP locks that pair for 15 minutes.
 * Keyed on email + IP so an attacker cannot lock a real user out from elsewhere.
 */
class LoginThrottle
{
    public const MAX = 5;
    public const LOCK_SECONDS = 900;

    private static function key(string $email): string
    {
        return 'login-fail:' . hash('sha256', mb_strtolower(trim($email)) . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'cli'));
    }

    /** Seconds left on the lock, or 0 when the email may try again. */
    public static function lockedFor(string $email): int
    {
        $row = cache()->get(self::key($email));
        return is_array($row) && $row['n'] >= self::MAX ? max(0, $row['until'] - time()) : 0;
    }

    public static function fail(string $email): void
    {
        $row = cache()->get(self::key($email));
        $n = (is_array($row) ? $row['n'] : 0) + 1;
        cache()->put(self::key($email), ['n' => $n, 'until' => time() + self::LOCK_SECONDS], self::LOCK_SECONDS);
    }

    public static function clear(string $email): void
    {
        cache()->forget(self::key($email));
    }
}
