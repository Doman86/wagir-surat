<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteTaskRequest;
use App\Http\Resources\TugasResource;
use App\Models\DisposisiPenerima;
use App\Services\SuratWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TugasController extends Controller
{
    public function __construct(private readonly SuratWorkflowService $workflow) {}

    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->penugasan()
            ->with(['suratMasuk', 'kasi', 'dokumen.ocr', 'tahapan.disposisi.tahapan'])
            ->latest('id');

        $query->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')));

        $perPage = min((int) $request->integer('per_page', 10), 100);

        return response()->json([
            'data' => TugasResource::collection($query->paginate($perPage)->items()),
            'meta' => [
                'total' => $query->count(),
            ],
        ]);
    }

    public function show(Request $request, DisposisiPenerima $tugas): TugasResource
    {
        $this->authorize('view', $tugas);

        $tugas->load(['suratMasuk.creator', 'suratMasuk.disposisi.tahapan', 'kasi', 'dokumen.ocr', 'tahapan.disposisi.tahapan']);

        return new TugasResource($tugas);
    }

    public function konfirmasi(Request $request, DisposisiPenerima $tugas): JsonResponse
    {
        $this->authorize('act', $tugas);
        $tugas = $this->workflow->confirmTask($tugas, $request->user());

        return response()->json(['message' => 'Tugas dikonfirmasi.', 'data' => new TugasResource($tugas)]);
    }

    public function mulai(Request $request, DisposisiPenerima $tugas): JsonResponse
    {
        $this->authorize('act', $tugas);
        $tugas = $this->workflow->startTask($tugas, $request->user());

        return response()->json(['message' => 'Tugas mulai diproses.', 'data' => new TugasResource($tugas)]);
    }

    public function selesai(CompleteTaskRequest $request, DisposisiPenerima $tugas): JsonResponse
    {
        $tugas = $this->workflow->completeTask(
            $tugas,
            $request->user(),
            $request->safe()->except('dokumen'),
            $request->file('dokumen'),
        );

        return response()->json(['message' => 'Tugas ditandai selesai.', 'data' => new TugasResource($tugas)]);
    }

    public function kembalikan(Request $request, DisposisiPenerima $tugas): JsonResponse
    {
        $this->authorize('act', $tugas);

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:2000'],
            'status' => ['nullable', Rule::in(['dikembalikan'])],
        ]);

        $tugas = $this->workflow->returnTask($tugas, $request->user(), $data['alasan']);

        return response()->json(['message' => 'Tugas dikembalikan untuk perbaikan.', 'data' => new TugasResource($tugas)]);
    }
}
