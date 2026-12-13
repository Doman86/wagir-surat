<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArsipResource;
use App\Models\Arsip;
use App\Models\Dokumen;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Services\ZipBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ArsipController extends Controller
{
    public function __construct(private readonly ZipBuilder $zip) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('arsip.view'), 403);

        $query = Arsip::query()->with('dokumen')->visibleTo($request->user());
        $this->applyFilters($query, $request);

        $kategori = (clone $query)->reorder()
            ->selectRaw('kategori, count(*) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori');

        $perPage = min((int) $request->integer('per_page', 10), 100);
        $data = $query->latest('tanggal')->latest('id')->paginate($perPage);

        return response()->json([
            'data' => ArsipResource::collection($data->items()),
            'meta' => [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'kategori' => $kategori,
            ],
        ]);
    }

    public function unduhZip(Request $request)
    {
        abort_unless($request->user()->hasPermission('arsip.download'), 403);

        $query = Arsip::query()->with('dokumen')->visibleTo($request->user());
        $this->applyFilters($query, $request);

        $files = [];

        foreach ($query->get() as $arsip) {
            $dokumen = $arsip->dokumen;

            if (! $dokumen || ! Storage::disk('public')->exists($dokumen->path)) {
                continue;
            }

            $files[] = [
                'name' => 'arsip-'.$arsip->id.'-'.$dokumen->nama_asli,
                'content' => Storage::disk('public')->get($dokumen->path),
            ];
        }

        if ($files === []) {
            abort(404, 'Tidak ada dokumen yang dapat diunduh.');
        }

        $path = $this->zip->make($files);

        return response()->download($path, 'arsip-wagir-'.now()->format('Ymd-His').'.zip')->deleteFileAfterSend(true);
    }

    private function applyFilters($query, Request $request): void
    {
        $query->when($request->filled('q'), function ($query) use ($request) {
            $term = '%'.$request->string('q').'%';
            $query->where(function ($query) use ($term) {
                $query->where('nomor_surat', 'like', $term)
                    ->orWhere('nomor_agenda', 'like', $term)
                    ->orWhere('pengirim', 'like', $term)
                    ->orWhere('tujuan', 'like', $term)
                    ->orWhere('perihal', 'like', $term)
                    ->orWhere('judul', 'like', $term)
                    ->orWhere('search_text', 'like', $term);
            });
        })
            ->when($request->filled('kategori'), fn ($query) => $query->where('kategori', $request->string('kategori')))
            ->when($request->filled('dari'), fn ($query) => $query->whereDate('tanggal', '>=', $request->date('dari')))
            ->when($request->filled('sampai'), fn ($query) => $query->whereDate('tanggal', '<=', $request->date('sampai')))
            ->when($request->filled('tahun'), fn ($query) => $query->whereYear('tanggal', (int) $request->integer('tahun')))
            ->when($request->filled('bulan'), fn ($query) => $query->whereMonth('tanggal', (int) $request->integer('bulan')));
    }
}
