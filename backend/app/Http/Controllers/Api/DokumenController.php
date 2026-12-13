<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DokumenResource;
use App\Models\Dokumen;
use App\Models\OcrResult;
use App\Services\ArchiveService;
use App\Services\DocumentService;
use App\Services\OcrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DokumenController extends Controller
{
    public function __construct(
        private readonly DocumentService $documents,
        private readonly ArchiveService $archive,
        private readonly OcrService $ocr,
    ) {}

    public function unduh(Request $request, Dokumen $dokumen)
    {
        $this->authorize('view', $dokumen);

        abort_unless(Storage::disk('public')->exists($dokumen->path), 404, 'File tidak ditemukan.');

        return Storage::disk('public')->download($dokumen->path, $dokumen->nama_asli);
    }

    public function destroy(Request $request, Dokumen $dokumen): JsonResponse
    {
        $this->authorize('delete', $dokumen);
        $this->documents->delete($dokumen);

        return response()->json(['message' => 'Dokumen dihapus.']);
    }

    public function ocr(Request $request, Dokumen $dokumen): JsonResponse
    {
        $this->authorize('view', $dokumen);

        $data = $request->validate([
            'text' => ['nullable', 'string', 'max:200000'],
            'engine' => ['nullable', 'string', 'max:50'],
            'language' => ['nullable', 'string', 'max:20'],
            'confidence' => ['nullable', 'numeric', 'between:0,100'],
        ]);

        $text = $data['text'] ?? null;
        $engine = $data['engine'] ?? 'manual';

        if ($text === null) {
            $text = $this->ocr->extract($dokumen);
            $engine = 'tesseract';
        }

        $result = OcrResult::query()->updateOrCreate(
            ['dokumen_id' => $dokumen->id],
            [
                'text' => $text,
                'engine' => $engine,
                'language' => $data['language'] ?? 'id',
                'confidence' => $data['confidence'] ?? null,
            ],
        );

        $this->archive->updateSearchText($dokumen, $text);

        return response()->json([
            'message' => 'Hasil OCR disimpan.',
            'data' => ['text' => $result->text, 'engine' => $result->engine],
        ]);
    }
}
