<?php

namespace App\Services;

use App\Models\DisposisiTahapan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Support\SuratStatus;
use App\Support\TugasStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class LaporanService
{
    public function build(string $jenis, array $filters, User $user): array
    {
        return match ($jenis) {
            'surat_masuk' => $this->suratMasuk($filters, $user),
            'surat_keluar' => $this->suratKeluar($filters),
            'disposisi' => $this->disposisi($filters, $user),
            'tugas' => $this->tugas($filters, $user),
            'belum_selesai' => $this->belumSelesai($filters, $user),
            'rekap_bulanan' => $this->rekapBulanan($filters),
            'rekap_tahunan' => $this->rekapTahunan($filters),
            default => $this->suratMasuk($filters, $user),
        };
    }

    private function suratMasuk(array $filters, User $user): array
    {
        $query = SuratMasuk::query()->visibleTo($user)->with('creator');
        $this->applyDateFilters($query, $filters, 'tanggal_diterima');
        $this->applyKasiFilter($query, $filters);

        $query->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['pengirim']), fn ($q) => $q->where(function ($q) use ($filters) {
                $q->where('asal_surat', 'like', '%'.$filters['pengirim'].'%')
                    ->orWhere('pengirim', 'like', '%'.$filters['pengirim'].'%');
            }))
            ->orderBy('tanggal_diterima');

        $rows = $query->get()->map(fn (SuratMasuk $surat) => [
            $surat->nomor_agenda,
            $surat->tanggal_diterima?->format('d/m/Y'),
            $surat->nomor_surat ?? '-',
            $surat->asal_surat,
            $surat->perihal,
            SuratStatus::label($surat->status),
            $surat->creator?->name ?? '-',
        ])->all();

        return [
            'judul' => 'Laporan Surat Masuk',
            'headings' => ['No. Agenda', 'Tgl Diterima', 'No. Surat', 'Asal Surat', 'Perihal', 'Status', 'Dicatat Oleh'],
            'rows' => $rows,
            'ringkasan' => [
                'Total surat' => count($rows),
                'Selesai' => $query->get()->where('status', SuratStatus::SELESAI)->count(),
            ],
        ];
    }

    private function suratKeluar(array $filters): array
    {
        $query = SuratKeluar::query();
        $this->applyDateFilters($query, $filters, 'tanggal');

        $query->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['q']), fn ($q) => $q->where(function ($q) use ($filters) {
                $term = '%'.$filters['q'].'%';
                $q->where('nomor_surat', 'like', $term)
                    ->orWhere('tujuan', 'like', $term)
                    ->orWhere('perihal', 'like', $term);
            }))
            ->orderBy('tanggal');

        $rows = $query->get()->map(fn (SuratKeluar $surat) => [
            $surat->nomor_surat,
            $surat->tanggal?->format('d/m/Y'),
            $surat->tujuan,
            $surat->perihal,
            $surat->jenis_surat ?? '-',
            $surat->penandatangan ?? '-',
            ucfirst($surat->status),
        ])->all();

        return [
            'judul' => 'Laporan Surat Keluar',
            'headings' => ['Nomor Surat', 'Tanggal', 'Tujuan', 'Perihal', 'Jenis Surat', 'Penandatangan', 'Status'],
            'rows' => $rows,
            'ringkasan' => ['Total surat' => count($rows)],
        ];
    }

    private function disposisi(array $filters, User $user): array
    {
        $query = DisposisiTahapan::query()
            ->with(['suratMasuk', 'user'])
            ->when($user->hasRole('kasi'), fn ($q) => $q->whereHas(
                'suratMasuk.penerima',
                fn ($q) => $q->where('kasi_id', $user->id),
            ));

        $this->applyDateFilters($query, $filters, 'created_at');

        $rows = $query->orderBy('created_at')->get()->map(fn (DisposisiTahapan $tahapan) => [
            $tahapan->created_at?->format('d/m/Y H:i'),
            $tahapan->suratMasuk?->nomor_agenda,
            $tahapan->suratMasuk?->perihal,
            $tahapan->tahap === 'camat' ? 'Camat' : 'Sekcam',
            $tahapan->nama_pengguna,
            $tahapan->instruksi,
            $tahapan->diteruskan_kepada ?? '-',
        ])->all();

        return [
            'judul' => 'Laporan Disposisi',
            'headings' => ['Waktu', 'No. Agenda', 'Perihal', 'Tahap', 'Pengguna', 'Instruksi', 'Diteruskan Kepada'],
            'rows' => $rows,
            'ringkasan' => ['Total disposisi' => count($rows)],
        ];
    }

    private function tugas(array $filters, User $user): array
    {
        $query = \App\Models\DisposisiPenerima::query()->with(['suratMasuk', 'kasi']);

        if ($user->hasRole('kasi')) {
            $query->where('kasi_id', $user->id);
        }

        $this->applyDateFilters($query, $filters, 'created_at');
        $this->applyKasiFilter($query, $filters);

        $query->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->orderBy('created_at');

        $rows = $query->get()->map(fn ($tugas) => [
            $tugas->suratMasuk?->nomor_agenda,
            $tugas->suratMasuk?->perihal,
            $tugas->kasi?->name,
            TugasStatus::label($tugas->status),
            $tugas->tenggat?->format('d/m/Y') ?? '-',
            $tugas->completed_at?->format('d/m/Y H:i') ?? '-',
            $tugas->hasil ?? '-',
        ])->all();

        return [
            'judul' => 'Laporan Tugas Kasi',
            'headings' => ['No. Agenda', 'Perihal', 'Kasi', 'Status', 'Tenggat', 'Selesai Pada', 'Hasil'],
            'rows' => $rows,
            'ringkasan' => [
                'Total tugas' => count($rows),
                'Selesai' => collect($rows)->filter(fn ($row) => $row[3] === TugasStatus::label(TugasStatus::SELESAI))->count(),
            ],
        ];
    }

    private function belumSelesai(array $filters, User $user): array
    {
        $query = SuratMasuk::query()->visibleTo($user)->with('creator');
        $this->applyDateFilters($query, $filters, 'tanggal_diterima');
        $this->applyKasiFilter($query, $filters);

        $rows = $query->whereIn('status', SuratStatus::active())
            ->orderBy('tanggal_diterima')
            ->get()
            ->map(fn (SuratMasuk $surat) => [
                $surat->nomor_agenda,
                $surat->tanggal_diterima?->format('d/m/Y'),
                $surat->asal_surat,
                $surat->perihal,
                SuratStatus::label($surat->status),
                $surat->currentHolder?->name ?? '-',
                $surat->created_at?->diffForHumans(),
            ])->all();

        return [
            'judul' => 'Laporan Surat Belum Selesai',
            'headings' => ['No. Agenda', 'Tgl Diterima', 'Asal Surat', 'Perihal', 'Status', 'Pemegang Saat Ini', 'Usia Surat'],
            'rows' => $rows,
            'ringkasan' => ['Surat belum selesai' => count($rows)],
        ];
    }

    private function rekapBulanan(array $filters): array
    {
        $tahun = (int) ($filters['tahun'] ?? now()->year);
        $rows = [];

        foreach (range(1, 12) as $bulan) {
            $masuk = SuratMasuk::query()
                ->whereYear('tanggal_diterima', $tahun)
                ->whereMonth('tanggal_diterima', $bulan)
                ->count();
            $keluar = SuratKeluar::query()
                ->whereYear('tanggal', $tahun)
                ->whereMonth('tanggal', $bulan)
                ->count();
            $selesai = SuratMasuk::query()
                ->where('status', SuratStatus::SELESAI)
                ->whereYear('tanggal_diterima', $tahun)
                ->whereMonth('tanggal_diterima', $bulan)
                ->count();

            $rows[] = [Carbon::create($tahun, $bulan, 1)->translatedFormat('F'), $masuk, $keluar, $selesai];
        }

        return [
            'judul' => 'Rekapitulasi Bulanan Tahun '.$tahun,
            'headings' => ['Bulan', 'Surat Masuk', 'Surat Keluar', 'Surat Selesai'],
            'rows' => $rows,
            'ringkasan' => [
                'Total surat masuk' => array_sum(array_column($rows, 1)),
                'Total surat keluar' => array_sum(array_column($rows, 2)),
            ],
        ];
    }

    private function rekapTahunan(array $filters): array
    {
        $dari = (int) ($filters['tahun_dari'] ?? now()->year - 4);
        $sampai = (int) ($filters['tahun_sampai'] ?? now()->year);
        $rows = [];

        foreach (range($dari, $sampai) as $tahun) {
            $rows[] = [
                $tahun,
                SuratMasuk::query()->whereYear('tanggal_diterima', $tahun)->count(),
                SuratKeluar::query()->whereYear('tanggal', $tahun)->count(),
                SuratMasuk::query()->where('status', SuratStatus::SELESAI)->whereYear('tanggal_diterima', $tahun)->count(),
            ];
        }

        return [
            'judul' => 'Rekapitulasi Tahunan '.$dari.' - '.$sampai,
            'headings' => ['Tahun', 'Surat Masuk', 'Surat Keluar', 'Surat Selesai'],
            'rows' => $rows,
            'ringkasan' => ['Periode' => $dari.' - '.$sampai],
        ];
    }

    private function applyDateFilters(Builder $query, array $filters, string $column): void
    {
        $query->when(! empty($filters['dari']), fn ($q) => $q->whereDate($column, '>=', $filters['dari']))
            ->when(! empty($filters['sampai']), fn ($q) => $q->whereDate($column, '<=', $filters['sampai']))
            ->when(! empty($filters['bulan']), fn ($q) => $q->whereMonth($column, (int) $filters['bulan']))
            ->when(! empty($filters['tahun']), fn ($q) => $q->whereYear($column, (int) $filters['tahun']));
    }

    private function applyKasiFilter(Builder $query, array $filters): void
    {
        if (empty($filters['kasi_id']) || ! method_exists($query->getModel(), 'penerima')) {
            return;
        }

        $query->whereHas('penerima', fn ($q) => $q->where('kasi_id', (int) $filters['kasi_id']));
    }

    public function periode(array $filters): string
    {
        if (! empty($filters['dari']) || ! empty($filters['sampai'])) {
            return ($filters['dari'] ?? 'awal').' s.d. '.($filters['sampai'] ?? 'sekarang');
        }

        if (! empty($filters['bulan']) && ! empty($filters['tahun'])) {
            return Carbon::create((int) $filters['tahun'], (int) $filters['bulan'], 1)->translatedFormat('F Y');
        }

        if (! empty($filters['tahun'])) {
            return 'Tahun '.$filters['tahun'];
        }

        return 'Semua periode';
    }
}
