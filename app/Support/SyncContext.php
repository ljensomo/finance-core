<?php

namespace App\Support;

/**
 * Tracks whether the current request is applying remote sync mutations so
 * Eloquent model hooks avoid double-bumping versions or re-running web cascades.
 */
final class SyncContext
{
    private static bool $applyingSync = false;

    public static function isApplyingSync(): bool
    {
        return self::$applyingSync;
    }

    /**
     * Execute a callback while sync mode is active.
     *
     * @template T
     * @param  callable(): T  $callback
     * @return T
     */
    public static function runInSync(callable $callback): mixed
    {
        $previous = self::$applyingSync;
        self::$applyingSync = true;

        try {
            return $callback();
        } finally {
            self::$applyingSync = $previous;
        }
    }
}
