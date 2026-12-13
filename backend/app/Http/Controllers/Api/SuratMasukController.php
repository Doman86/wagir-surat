<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CamatDispositionRequest;
use App\Http\Requests\ReminderRequest;
use App\Http\Requests\SekcamDispositionRequest;
use App\Http\Requests\StoreSuratMasukRequest;
use App\Http\Requests\UpdateSuratMasukRequest;
use App\Http\Resources\SuratMasukDetailResource;
use App\Http\Resources\SuratMasukResource;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\SuratWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class SuratMasukController extends Controller
{
    public function __construct(private readonly SuratWorkflowService $workflow) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', SuratMasuk::class);

        $query = SuratMasuk::query()
            ->visibleTo($request->user())
            ->with('creator', 'currentHolder', 'penerima');

        $this->applyFilters($query, $request);
        $counts = (clone $query)
            ->reorder()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $perPage = min((int) $request->integer('per_page', 10), 100);
        $data = $query->orderByDesc('tanggal_diterima')->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'data' => SuratMasukResource::collection($data->items()),
            'meta' => [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'counts' => $counts,
            ],
        ]);
    }

    public function show(Request $request, SuratMasuk $surat): SuratMasukDetailResource
    {
        $this->authorize('view', $surat);

        $surat->load([
            'creator.role', 'creator.jabatan', 'currentHolder',
            'disposisi.tahapan.revisi',
            'penerima.kasi', 'penerima.dokumen.ocr', 'penerima.tahapan.disposisi.tahapan',
            'dokumen.uploader', 'dokumen.ocr',
            'riwayat.user',
        ]);

        return new SuratMasukDetailResource($surat);
    }

    public function store(StoreSuratMasukRequest $request): JsonResponse
    {
        $surat = $this->workflow->create(
            $request->safe()->except('dokumen'),
            $request->user(),
            $request->file('dokumen'),
        );

        return $this->detailResponse($surat, 'Surat masuk berhasil dicatat.', 201);
    }

    public function update(UpdateSuratMasukRequest $request, SuratMasuk $surat): JsonResponse
    {
        $surat = $this->workflow->update($surat, $request->validated(), $request->user());

        return $this->detailResponse($surat, 'Data surat berhasil diperbarui.');
    }

    public function teruskanCamat(Request $request, SuratMasuk $surat): JsonResponse
    {
        $this->authorize('forwardToCamat', $surat);
        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:1000']]);

        $surat = $this->workflow->forwardToCamat($surat, $request->user(), $data['catatan'] ?? null);

        return $this->detailResponse($surat, 'Surat diteruskan kepada Camat.');
    }

    public function baca(Request $request, SuratMasuk $surat): JsonResponse
    {
        $this->authorize('view', $surat);
        $surat = $this->workflow->markRead($surat, $request->user());

        return $this->detailResponse($surat, 'Surat ditandai telah dibaca.');
    }

    public function disposisiCamat(CamatDispositionRequest $request, SuratMasuk $surat): JsonResponse
    {
        $data = $request->validated();
        $forward = $request->boolean('teruskan', true);
        unset($data['teruskan']);

        $surat = $this->workflow->saveCamatDisposition($surat, $request->user(), $data, $forward);

        return $this->detailResponse(
            $surat,
            $forward ? 'Disposisi Camat disimpan dan diteruskan kepada Sekcam.' : 'Disposisi Camat disimpan.',
        );
    }

    public function disposisiSekcam(SekcamDispositionRequest $request, SuratMasuk $surat): JsonResponse
    {
        $surat = $this->workflow->saveSekcamDisposition($surat, $request->user(), $request->validated());

        return $this->detailResponse($surat, 'Tugas berhasil diteruskan kepada Kasi terpilih.');
    }

    public function pengingat(ReminderRequest $request, SuratMasuk $surat): JsonResponse
    {
        $target = null;
        if (! empty($request->validated()['user_id'])) {
            $target = User::query()->findOrFail($request->validated()['user_id']);
        }

        $this->workflow->sendReminder($surat, $request->user(), $request->validated()['pesan'], $target);

        return response()->json(['message' => 'Pengingat berhasil dikirim.']);
    }

    public function unggahDokumen(Request $request, SuratMasuk $surat): JsonResponse
    {
        $this->authorize('view', $surat);

        if (! $request->user()->hasPermission('surat_masuk.update')) {
            throw ValidationException::withMessages(['dokumen' => 'Anda tidak berhak menambah dokumen.']);
        }

        $request->validate([
            'dokumen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $this->workflow->addSuratDocument($surat, $request->file('dokumen'), $request->user());

        return response()->json(['message' => 'Dokumen berhasil diunggah.'], 201);
    }

    public function pdfDisposisi(Request $request, SuratMasuk $surat)
    {
        $this->authorize('view', $surat);

        $surat->load(['creator', 'disposisi.tahapan', 'penerima.kasi', 'tahapan.user']);

        $pdf = Pdf::loadView('pdf.lembar-disposisi', [
            'surat' => $surat,
            'kecamatan' => config('wagir.kecamatan'),
            'kabupaten' => config('wagir.kabupaten'),
        ])->setPaper('a4', 'portrait');

        $filename = 'lembar-disposisi-'.preg_replace('/[^A-Za-z0-9._-]+/', '-', $surat->nomor_agenda).'.pdf';

        return $pdf->download($filename);
    }

    public function destroy(SuratMasuk $surat): JsonResponse
    {
        $this->authorize('delete', $surat);
        $surat->delete();

        return response()->json(['message' => 'Surat dihapus.']);
    }

    private function detailResponse(SuratMasuk $surat, string $message, int $status = 200): JsonResponse
    {
        $surat->load([
            'creator.role', 'creator.jabatan', 'currentHolder',
            'disposisi.tahapan.revisi',
            'penerima.kasi', 'penerima.dokumen.ocr', 'penerima.tahapan.disposisi.tahapan',
            'dokumen.uploader', 'dokumen.ocr',
            'riwayat.user',
        ]);

        return (new SuratMasukDetailResource($surat))
            ->additional(['message' => $message])
            ->response()
            ->setStatusCode($status);
    }

    private function applyFilters($query, Request $request): void
    {
        $query->when($request->filled('q'), function ($query) use ($request) {
            $term = '%'.$request->string('q').'%';
            $query->where(function ($query) use ($term) {
                $query->where('nomor_agenda', 'like', $term)
                    ->orWhere('nomor_surat', 'like', $term)
                    ->orWhere('asal_surat', 'like', $term)
                    ->orWhere('pengirim', 'like', $term)
                    ->orWhere('perihal', 'like', $term)
                    ->orWhere('isi_ringkas', 'like', $term);
            });
        })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('sifat'), fn ($query) => $query->where('sifat', $request->string('sifat')))
            ->when($request->filled('dari'), fn ($query) => $query->whereDate('tanggal_diterima', '>=', $request->date('dari')))
            ->when($request->filled('sampai'), fn ($query) => $query->whereDate('tanggal_diterima', '<=', $request->date('sampai')));
    }
}
