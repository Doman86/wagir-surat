<?php

namespace App\Support;

class Roles
{
    public const ADMIN = 'admin';
    public const PELAYANAN = 'pelayanan';
    public const CAMAT = 'camat';
    public const SEKCAM = 'sekcam';
    public const KASI = 'kasi';

    /** @return array<int, string> */
    public static function all(): array
    {
        return [self::ADMIN, self::PELAYANAN, self::CAMAT, self::SEKCAM, self::KASI];
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::ADMIN => 'Administrator',
            self::PELAYANAN => 'Pelayanan',
            self::CAMAT => 'Camat',
            self::SEKCAM => 'Sekretaris Camat',
            self::KASI => 'Kepala Seksi',
        ];
    }
}
