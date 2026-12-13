<?php

namespace App\Http\Resources;

use App\Support\TugasStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TugasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $surat = $this->whenLoaded('suratMasuk');

        return [
            'id' => $this->id,
            'surat_masuk_id' => $this->surat_masuk_id,
            'nomor_agenda' => $this->whenLoaded('suratMasuk', fn () => $this->suratMasuk->nomor_agenda),
            'nomor_surat' => $this->whenLoaded('suratMasuk', fn () => $this->suratMasuk->nomor_surat),
            'perihal' => $this->whenLoaded('suratMasuk', fn () => $this->suratMasuk->perihal),
            'asal_surat' => $this->whenLoaded('suratMasuk', fn () => $this->suratMasuk->asal_surat),
            'kasi' => $this->whenLoaded('kasi', fn () => [
                'id' => $this->kasi?->id,
                'name' => $this->kasi?->name,
            ]),
            'instruksi_khusus' => $this->instruksi_khusus,
            'urutan' => (int) $this->urutan,
            'metode' => $this->metode,
            'status' => $this->status,
            'status_label' => TugasStatus::label($this->status),
            'tenggat' => $this->tenggat?->toDateString(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'hasil' => $this->hasil,
            'catatan_hasil' => $this->catatan_hasil,
            'dokumen' => DokumenResource::collection($this->whenLoaded('dokumen')),
            'instruksi_camat' => $this->whenLoaded('tahapan', fn () => $this->tahapan?->disposisi?->tahapan?->firstWhere('tahap', 'camat')?->instruksi),
            'instruksi_sekcam' => $this->whenLoaded('tahapan', fn () => $this->tahapan?->instruksi),
            'can_confirm' => $this->status === TugasStatus::MENUNGGU,
            'can_work' => in_array($this->status, [TugasStatus::DIKONFIRMASI, TugasStatus::DIPROSES], true),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
