<?php

namespace App\Libraries;

/**
 * Daftar peran tetap Tiketin. ID sama dengan isi tabel user_role.
 */
final class Roles
{
    public const ADMIN     = 1;
    public const ORGANIZER = 2;
    public const OFFICER   = 3;
    public const CUSTOMER  = 4;

    public const SLUGS = [
        'admin'     => self::ADMIN,
        'organizer' => self::ORGANIZER,
        'officer'   => self::OFFICER,
        'customer'  => self::CUSTOMER,
    ];

    public const LABELS = [
        self::ADMIN     => 'Super Admin',
        self::ORGANIZER => 'Organizer',
        self::OFFICER   => 'Ticket Officer',
        self::CUSTOMER  => 'Customer',
    ];

    public static function idFromSlug(string $slug): int
    {
        return self::SLUGS[$slug] ?? 0;
    }

    public static function label(int $id): string
    {
        return self::LABELS[$id] ?? '-';
    }

    public static function current(): int
    {
        return (int) session()->get('role');
    }

    public static function is(int ...$roles): bool
    {
        return in_array(self::current(), $roles, true);
    }
}
