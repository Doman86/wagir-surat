<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExcelExporter;
use App\Services\LaporanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    private const JENIS = ['surat_masuk', 'surat_keluar', 'disposisi', 'tugas', 'belum_selesai', 'rekap_bulanan', 'rekap_tahunan'];

    public function __construct(
        private readonly LaporanService $laporan,
        private readonly ExcelExporter $excel,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('laporan.view'), 403);

        $jenis = $this->validateJenis($request);
        $filters = $request->only([
            'dari', 'sampai', 'bulan', 'tahun', 'tahun_dari', 'tahun_sampai',
            'status', 'pengirim', 'kasi_id', 'q',
        ]);
        $data = $this->laporan->build($jenis, $filters, $request->user());

        return response()->json(array_merge($data, [
            'jenis' => $jenis,
            'periode' => $this->laporan->periode($filters),
        ]));
    }

    public function export(Request $request, string $format)
    {
        abort_unless($request->user()->hasPermission('laporan.view'), 403);

        $jenis = $this->validateJenis($request);
        $filters = $request->only([
            'dari', 'sampai', 'bulan', 'tahun', 'tahun_dari', 'tahun_sampai',
            'status', 'pengirim', 'kasi_id', 'q',
        ]);
        $data = $this->laporan->build($jenis, $filters, $request->user());
        $filename = 'laporan-'.str_replace('_', '-', $jenis).'-'.now()->format('Ymd-His');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('pdf.laporan', [
                'judul' => $data['judul'],
                'periode' => $this->laporan->periode($filters),
                'headings' => $data['headings'],
                'rows' => $data['rows'],
                'ringkasan' => $data['ringkasan'],
            ])->setPaper('a4', 'landscape');

            return $pdf->download($filename.'.pdf');
        }

        return $this->excel->download($filename.'.xls', $data['headings'], $data['rows']);
    }

    private function validateJenis(Request $request): string
    {
        $validated = $request->validate([
            'jenis' => ['required', 'in:'.implode(',', self::JENIS)],
        ]);

        return $validated['jenis'];
    }
}
