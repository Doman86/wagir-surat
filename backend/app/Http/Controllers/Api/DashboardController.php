<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotifikasiResource;
use App\Http\Resources\SuratMasukResource;
use App\Models\Notifikasi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\TindakLanjut;
use App\Support\SuratStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $canViewSurat = $user->hasPermission('surat_masuk.view');

        $suratQuery = SuratMasuk::query()->visibleTo($user);
        $statusCounts = (clone $suratQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $tugasSaya = $user->penugasan()
            ->whereNotIn('status', ['selesai', 'dikembalikan'])
            ->count();

        $suratTerbaru = $canViewSurat
            ? (clone $suratQuery)->with('creator', 'penerima')->latest('tanggal_diterima')->limit(5)->get()
            : collect();

        $notifikasi = Notifikasi::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->limit(5)
            ->get();

        $aktivitas = \App\Models\RiwayatSurat::query()
            ->when($user->hasRole('kasi'), fn ($query) => $query->whereHas(
                'suratMasuk.penerima',
                fn ($q) => $q->where('kasi_id', $user->id),
            ))
            ->latest('created_at')
            ->limit(8)
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'aksi' => $item->aksi,
                'nama_pengguna' => $item->nama_pengguna,
                'surat_masuk_id' => $item->surat_masuk_id,
                'keterangan' => $item->keterangan,
                'status_ke' => $item->status_ke,
                'created_at' => $item->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'sapaan' => $this->greeting(),
            'statistik' => [
                'surat_masuk_total' => (clone $suratQuery)->count(),
                'surat_masuk_aktif' => (clone $suratQuery)->whereIn('status', SuratStatus::active())->count(),
                'surat_masuk_selesai' => (clone $suratQuery)->where('status', SuratStatus::SELESAI)->count(),
                'surat_keluar_bulan_ini' => SuratKeluar::query()
                    ->whereYear('tanggal', now()->year)
                    ->whereMonth('tanggal', now()->month)
                    ->count(),
                'tugas_saya' => $tugasSaya,
                'notifikasi_belum_dibaca' => Notifikasi::query()
                    ->where('user_id', $user->id)->whereNull('read_at')->count(),
                'tindak_lanjut_total' => TindakLanjut::query()
                    ->when($user->hasRole('kasi'), fn ($q) => $q->where('user_id', $user->id))
                    ->count(),
            ],
            'status_counts' => $statusCounts,
            'surat_terbaru' => SuratMasukResource::collection($suratTerbaru),
            'notifikasi_terbaru' => NotifikasiResource::collection($notifikasi),
            'aktivitas' => $aktivitas,
            'menu' => $this->menu($user),
        ]);
    }

    private function greeting(): string
    {
        $hour = (int) now()->format('H');

        return match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    private function menu($user): array
    {
        return [
            ['key' => 'surat-masuk', 'label' => 'Surat Masuk & Disposisi', 'permission' => $user->hasPermission('surat_masuk.view')],
            ['key' => 'surat-keluar', 'label' => 'Surat Keluar', 'permission' => $user->hasPermission('surat_keluar.view')],
            ['key' => 'arsip', 'label' => 'Arsip Dokumen', 'permission' => $user->hasPermission('arsip.view')],
            ['key' => 'laporan', 'label' => 'Laporan', 'permission' => $user->hasPermission('laporan.view')],
            ['key' => 'notifikasi', 'label' => 'Notifikasi', 'permission' => true],
            ['key' => 'pengguna', 'label' => 'Pengguna & Pengaturan', 'permission' => $user->hasPermission('users.manage')],
        ];
    }
}
