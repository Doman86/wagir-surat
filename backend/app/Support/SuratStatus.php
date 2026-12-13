<?php

namespace App\Support;

class SuratStatus
{
    public const DITERIMA_PELAYANAN = 'diterima_pelayanan';
    public const MENUNGGU_CAMAT = 'menunggu_camat';
    public const DIBACA_CAMAT = 'dibaca_camat';
    public const SUDAH_DISPOSISI_CAMAT = 'sudah_disposisi_camat';
    public const MENUNGGU_SEKCAM = 'menunggu_sekcam';
    public const DIBACA_SEKCAM = 'dibaca_sekcam';
    public const SUDAH_DISPOSISI_SEKCAM = 'sudah_disposisi_sekcam';
    public const MENUNGGU_KONFIRMASI_KASI = 'menunggu_konfirmasi_kasi';
    public const DIKONFIRMASI_KASI = 'dikonfirmasi_kasi';
    public const DIPROSES = 'diproses';
    public const SELESAI = 'selesai';
    public const DIKEMBALIKAN = 'dikembalikan';

    /**
     * Label bahasa Indonesia untuk setiap status.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::DITERIMA_PELAYANAN => 'Diterima Pelayanan',
            self::MENUNGGU_CAMAT => 'Menunggu Camat',
            self::DIBACA_CAMAT => 'Dibaca Camat',
            self::SUDAH_DISPOSISI_CAMAT => 'Sudah Didisposisi Camat',
            self::MENUNGGU_SEKCAM => 'Menunggu Sekcam',
            self::DIBACA_SEKCAM => 'Dibaca Sekcam',
            self::SUDAH_DISPOSISI_SEKCAM => 'Sudah Didisposisi Sekcam',
            self::MENUNGGU_KONFIRMASI_KASI => 'Menunggu Konfirmasi Kasi',
            self::DIKONFIRMASI_KASI => 'Sudah Dikonfirmasi Kasi',
            self::DIPROSES => 'Sedang Diproses',
            self::SELESAI => 'Selesai',
            self::DIKEMBALIKAN => 'Dikembalikan untuk Perbaikan',
        ];
    }

    public static function label(?string $status): string
    {
        return self::labels()[$status] ?? '-';
    }

    /**
     * Status yang dianggap masih berjalan (belum selesai / belum dikembalikan).
     *
     * @return array<int, string>
     */
    public static function active(): array
    {
        return [
            self::DITERIMA_PELAYANAN,
            self::MENUNGGU_CAMAT,
            self::DIBACA_CAMAT,
            self::SUDAH_DISPOSISI_CAMAT,
            self::MENUNGGU_SEKCAM,
            self::DIBACA_SEKCAM,
            self::SUDAH_DISPOSISI_SEKCAM,
            self::MENUNGGU_KONFIRMASI_KASI,
            self::DIKONFIRMASI_KASI,
            self::DIPROSES,
        ];
    }
}
