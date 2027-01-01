<?php

namespace App\Support;

use App\Models\User;

/**
 * Request-scoped hospital tenant context.
 *
 * The active hospital is ALWAYS resolved server-side from the authenticated user
 * (never from browser input, query strings, or untrusted headers).
 */
final class TenantContext
{
    private static ?int $hospitalId = null;

    private static bool $bypassed = false;

    private static bool $failClosed = false;

    public static function setHospitalId(?int $hospitalId): void
    {
        self::$hospitalId = $hospitalId;
        self::$bypassed = false;
        self::$failClosed = ($hospitalId === null);
    }

    public static function setFromUser(?User $user): void
    {
        if (! $user) {
            self::reset();

            return;
        }

        if ($user->isSystemAdmin()) {
            // Platform admins do not implicitly enter a tenant's clinical records.
            self::$hospitalId = $user->hospital_id ? (int) $user->hospital_id : null;
            self::$bypassed = true;
            self::$failClosed = false;

            return;
        }

        if ($user->hospital_id) {
            self::$hospitalId = (int) $user->hospital_id;
            self::$bypassed = false;
            self::$failClosed = false;

            return;
        }

        // Non-platform user without an assigned hospital must fail closed.
        self::$hospitalId = null;
        self::$bypassed = false;
        self::$failClosed = true;
    }

    public static function bypass(): void
    {
        self::$bypassed = true;
        self::$failClosed = false;
    }

    public static function reset(): void
    {
        self::$hospitalId = null;
        self::$bypassed = false;
        self::$failClosed = false;
    }

    public static function id(): ?int
    {
        return self::$hospitalId;
    }

    public static function hasHospital(): bool
    {
        return self::$hospitalId !== null;
    }

    public static function isBypassed(): bool
    {
        return self::$bypassed;
    }

    public static function shouldFailClosed(): bool
    {
        return self::$failClosed;
    }

    /**
     * Run a callback inside an explicit platform-level (unscoped) context.
     *
     * @template T
     * @param  callable(): T  $callback
     * @return T
     */
    public static function withoutTenantScope(callable $callback): mixed
    {
        $prevHospitalId = self::$hospitalId;
        $prevBypassed = self::$bypassed;
        $prevFailClosed = self::$failClosed;

        self::$bypassed = true;
        self::$failClosed = false;

        try {
            return $callback();
        } finally {
            self::$hospitalId = $prevHospitalId;
            self::$bypassed = $prevBypassed;
            self::$failClosed = $prevFailClosed;
        }
    }

    /**
     * Run a callback strictly scoped to the given hospital ID.
     *
     * @template T
     * @param  callable(): T  $callback
     * @return T
     */
    public static function runForHospital(int $hospitalId, callable $callback): mixed
    {
        $prevHospitalId = self::$hospitalId;
        $prevBypassed = self::$bypassed;
        $prevFailClosed = self::$failClosed;

        self::setHospitalId($hospitalId);

        try {
            return $callback();
        } finally {
            self::$hospitalId = $prevHospitalId;
            self::$bypassed = $prevBypassed;
            self::$failClosed = $prevFailClosed;
        }
    }
}
