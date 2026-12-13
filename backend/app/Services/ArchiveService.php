<?php

namespace App\Services;

use App\Models\Arsip;
use App\Models\DisposisiPenerima;
use App\Models\Dokumen;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;

class ArchiveService
{
    public function createFor(Dokumen $dokumen): Arsip
    {
        $owner = $dokumen->documentable;
        $attributes = [
            'judul' => $dokumen->nama_asli,
            'kategori' => $dokumen->kategori,
            'created_by' => $dokumen->uploaded_by,
        ];

        if ($owner instanceof SuratMasuk) {
            $attributes = array_merge($attributes, [
                'judul' => 'Surat Masuk - '.$owner->perihal,
                'nomor_surat' => $owner->nomor_surat,
                'nomor_agenda' => $owner->nomor_agenda,
                'pengirim' => $owner->pengirim ?: $owner->asal_surat,
                'perihal' => $owner->perihal,
                'tanggal' => $owner->tanggal_diterima,
            ]);
        } elseif ($owner instanceof SuratKeluar) {
            $attributes = array_merge($attributes, [
                'judul' => 'Surat Keluar - '.$owner->perihal,
                'nomor_surat' => $owner->nomor_surat,
                'tujuan' => $owner->tujuan,
                'perihal' => $owner->perihal,
                'tanggal' => $owner->tanggal,
            ]);
        } elseif ($owner instanceof DisposisiPenerima) {
            $surat = $owner->suratMasuk;
            $attributes = array_merge($attributes, [
                'judul' => 'Bukti Tindak Lanjut - '.($surat?->perihal ?? $dokumen->nama_asli),
                'nomor_surat' => $surat?->nomor_surat,
                'nomor_agenda' => $surat?->nomor_agenda,
                'pengirim' => $owner->kasi?->name,
                'perihal' => $surat?->perihal,
                'tanggal' => now()->toDateString(),
            ]);
        }

        return Arsip::query()->create(array_merge($attributes, ['dokumen_id' => $dokumen->id]));
    }

    public function updateSearchText(Dokumen $dokumen, string $text): void
    {
        Arsip::query()->where('dokumen_id', $dokumen->id)->update(['search_text' => $text]);
    }
}
