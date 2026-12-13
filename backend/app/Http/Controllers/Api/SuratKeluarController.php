<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuratKeluarRequest;
use App\Http\Resources\SuratKeluarResource;
use App\Models\Setting;
use App\Models\SuratKeluar;
use App\Services\DocumentService;
use App\Services\ExcelExporter;
use App\Services\LaporanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SuratKeluarController extends Controller
{
    public function __construct(
        private readonly DocumentService $documents,
        private readonly LaporanService $laporan,
        private readonly ExcelExporter $excel,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', SuratKeluar::class);

        $query = SuratKeluar::query()->with(['creator', 'dokumen.ocr']);
        $this->applyFilters($query, $request);

        $counts = (clone $query)->reorder()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $perPage = min((int) $request->integer('per_page', 10), 100);
        $data = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'data' => SuratKeluarResource::collection($data->items()),
            'meta' => [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'counts' => $counts,
            ],
        ]);
    }

    public function show(SuratKeluar $suratKeluar): SuratKeluarResource
    {
        $this->authorize('view', $suratKeluar);

        return new SuratKeluarResource($suratKeluar->load(['creator', 'dokumen.ocr']));
    }

    public function nextNumber(Request $request): JsonResponse
    {
        $this->authorize('viewAny', SuratKeluar::class);

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'kode_klasifikasi' => ['nullable', 'string', 'max:100'],
        ]);

        return response()->json($this->numberSuggestion($data['tanggal'], $data['kode_klasifikasi'] ?? null));
    }

    public function store(SuratKeluarRequest $request): JsonResponse
    {
        $data = $request->safe()->except('dokumen');
        $tanggal = Carbon::parse($data['tanggal']);
        $data['tahun'] = (int) $tanggal->year;

        $surat = DB::transaction(function () use ($data, $request, $tanggal) {
            $suggestion = $this->numberSuggestion($tanggal->toDateString(), $data['kode_klasifikasi'] ?? null);

            $data['nomor_surat'] = ! empty($data['nomor_surat']) ? $data['nomor_surat'] : $suggestion['nomor_surat'];
            $data['nomor_urut'] = $suggestion['nomor_urut'];
            $data['created_by'] = $request->user()->id;

            $surat = SuratKeluar::query()->create($data);

            if ($request->hasFile('dokumen')) {
                $this->documents->store($request->file('dokumen'), $surat, 'surat_keluar', $request->user());
            }

            return $surat;
        });

        return (new SuratKeluarResource($surat->load(['creator', 'dokumen.ocr'])))
            ->additional(['message' => 'Surat keluar berhasil disimpan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(SuratKeluarRequest $request, SuratKeluar $suratKeluar): JsonResponse
    {
        $data = $request->safe()->except('dokumen');
        $data['updated_by'] = $request->user()->id;
        $data['tahun'] = (int) Carbon::parse($data['tanggal'])->year;

        if (empty($data['nomor_surat'])) {
            $data['nomor_surat'] = $suratKeluar->nomor_surat;
        }

        DB::transaction(function () use ($suratKeluar, $data, $request) {
            $suratKeluar->update($data);

            if ($request->hasFile('dokumen')) {
                $this->documents->store($request->file('dokumen'), $suratKeluar, 'surat_keluar', $request->user());
            }
        });

        return (new SuratKeluarResource($suratKeluar->fresh()->load(['creator', 'dokumen.ocr'])))
            ->additional(['message' => 'Surat keluar diperbarui.']);
    }

    public function destroy(SuratKeluar $suratKeluar): JsonResponse
    {
        $this->authorize('delete', $suratKeluar);
        $suratKeluar->delete();

        return response()->json(['message' => 'Surat keluar dihapus.']);
    }

    public function rekap(Request $request): JsonResponse
    {
        $this->authorize('viewAny', SuratKeluar::class);
        $tahun = (int) $request->integer('tahun', now()->year);

        $rows = collect(range(1, 12))->map(function (int $bulan) use ($tahun) {
            return [
                'bulan' => $bulan,
                'label' => Carbon::create($tahun, $bulan, 1)->translatedFormat('F'),
                'total' => SuratKeluar::query()
                    ->whereYear('tanggal', $tahun)
                    ->whereMonth('tanggal', $bulan)
                    ->count(),
            ];
        });

        return response()->json([
            'tahun' => $tahun,
            'total' => $rows->sum('total'),
            'bulanan' => $rows,
        ]);
    }

    public function export(Request $request, string $format)
    {
        $this->authorize('viewAny', SuratKeluar::class);

        $filters = $request->only(['dari', 'sampai', 'bulan', 'tahun', 'status', 'q']);
        $laporan = $this->laporan->build('surat_keluar', $filters, $request->user());
        $filename = 'surat-keluar-'.now()->format('Ymd-His');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('pdf.laporan', [
                'judul' => $laporan['judul'],
                'periode' => $this->laporan->periode($filters),
                'headings' => $laporan['headings'],
                'rows' => $laporan['rows'],
                'ringkasan' => $laporan['ringkasan'],
            ])->setPaper('a4', 'landscape');

            return $pdf->download($filename.'.pdf');
        }

        return $this->excel->download($filename.'.xls', $laporan['headings'], $laporan['rows']);
    }

    private function numberSuggestion(string $tanggal, ?string $kode): array
    {
        $date = Carbon::parse($tanggal);
        $tahun = (int) $date->year;

        $urut = (int) SuratKeluar::withTrashed()
            ->where('tahun', $tahun)
            ->max('nomor_urut') + 1;

        $format = Setting::get('format_nomor_surat', '{urut}/{kode}/{tahun}');
        $kode = $kode ?: Setting::get('kode_klasifikasi_default', '');

        $nomor = str_replace(
            ['{urut}', '{kode}', '{tahun}', '{bulan}'],
            [
                str_pad((string) $urut, 3, '0', STR_PAD_LEFT),
                (string) $kode,
                (string) $tahun,
                $date->format('m'),
            ],
            (string) $format,
        );

        $nomor = trim(preg_replace('#/+#', '/', $nomor), '/');

        return [
            'nomor_urut' => $urut,
            'nomor_surat' => $nomor,
            'tahun' => $tahun,
            'format' => $format,
        ];
    }

    private function applyFilters($query, Request $request): void
    {
        $query->when($request->filled('q'), function ($query) use ($request) {
            $term = '%'.$request->string('q').'%';
            $query->where(function ($query) use ($term) {
                $query->where('nomor_surat', 'like', $term)
                    ->orWhere('tujuan', 'like', $term)
                    ->orWhere('perihal', 'like', $term)
                    ->orWhere('jenis_surat', 'like', $term)
                    ->orWhere('penandatangan', 'like', $term);
            });
        })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('tahun'), fn ($query) => $query->where('tahun', (int) $request->integer('tahun')))
            ->when($request->filled('bulan'), fn ($query) => $query->whereMonth('tanggal', (int) $request->integer('bulan')))
            ->when($request->filled('dari'), fn ($query) => $query->whereDate('tanggal', '>=', $request->date('dari')))
            ->when($request->filled('sampai'), fn ($query) => $query->whereDate('tanggal', '<=', $request->date('sampai')));
    }
}
