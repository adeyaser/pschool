<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Pengguna yang sedang login pada request ini. Diisi oleh AuthFilter (web)
 * atau ApiAuthFilter (REST API), dipakai oleh controller & service.
 */
final class Auth
{
    public const ROLES = ['owner', 'admin', 'teacher', 'parent'];

    /** @var array<string, mixed>|null */
    private static ?array $user = null;

    /** @param array<string, mixed>|null $user */
    public static function set(?array $user): void
    {
        self::$user = $user;
    }

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        return self::$user;
    }

    /** @return array<string, mixed> */
    public static function require(): array
    {
        if (self::$user === null) {
            throw new RuntimeException('Tidak ada pengguna terautentikasi pada request ini.');
        }

        return self::$user;
    }

    public static function id(): string
    {
        return (string) self::require()['id'];
    }

    public static function role(): string
    {
        return (string) self::require()['role'];
    }

    public static function schoolId(): ?string
    {
        return self::require()['school_id'] ?? null;
    }

    public static function is(string ...$roles): bool
    {
        return self::$user !== null && in_array(self::$user['role'], $roles, true);
    }
}
