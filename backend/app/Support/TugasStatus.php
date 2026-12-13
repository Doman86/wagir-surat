<?php

namespace App\Support;

class TugasStatus
{
    public const MENUNGGU = 'menunggu';
    public const MENUNGGU_ANTRIAN = 'menunggu_antrian';
    public const DIKONFIRMASI = 'dikonfirmasi';
    public const DIPROSES = 'diproses';
    public const SELESAI = 'selesai';
    public const DIKEMBALIKAN = 'dikembalikan';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::MENUNGGU => 'Menunggu Konfirmasi',
            self::MENUNGGU_ANTRIAN => 'Menunggu Antrian',
            self::DIKONFIRMASI => 'Sudah Dikonfirmasi',
            self::DIPROSES => 'Sedang Diproses',
            self::SELESAI => 'Selesai',
            self::DIKEMBALIKAN => 'Dikembalikan untuk Perbaikan',
        ];
    }

    public static function label(?string $status): string
    {
        return self::labels()[$status] ?? '-';
    }
}
