<?php

namespace App\Http\Resources;

use App\Support\SuratStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SuratMasukResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor_agenda' => $this->nomor_agenda,
            'nomor_surat' => $this->nomor_surat,
            'asal_surat' => $this->asal_surat,
            'pengirim' => $this->pengirim,
            'tanggal_surat' => $this->tanggal_surat?->toDateString(),
            'tanggal_diterima' => $this->tanggal_diterima?->toDateString(),
            'perihal' => $this->perihal,
            'isi_ringkas' => $this->isi_ringkas,
            'indeks' => $this->indeks,
            'kode' => $this->kode,
            'is_rahasia' => $this->is_rahasia,
            'is_penting' => $this->is_penting,
            'is_rutin' => $this->is_rutin,
            'sifat' => $this->sifat,
            'status' => $this->status,
            'status_label' => SuratStatus::label($this->status),
            'tanggal_selesai' => $this->tanggal_selesai?->toDateString(),
            'catatan' => $this->catatan,
            'created_by' => $this->created_by,
            'current_holder_id' => $this->current_holder_id,
            'creator' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'current_holder' => $this->whenLoaded('currentHolder', fn () => $this->currentHolder?->name),
            'jumlah_tugas' => $this->whenLoaded('penerima', fn () => $this->penerima->count()),
            'jumlah_tugas_selesai' => $this->whenLoaded('penerima', fn () => $this->penerima->where('status', 'selesai')->count()),
            'jumlah_dokumen' => $this->whenLoaded('dokumen', fn () => $this->dokumen->count()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
