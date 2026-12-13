<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SuratKeluarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor_urut' => $this->nomor_urut,
            'nomor_surat' => $this->nomor_surat,
            'tanggal' => $this->tanggal?->toDateString(),
            'tahun' => $this->tahun,
            'tujuan' => $this->tujuan,
            'perihal' => $this->perihal,
            'jenis_surat' => $this->jenis_surat,
            'penandatangan' => $this->penandatangan,
            'kode_klasifikasi' => $this->kode_klasifikasi,
            'isi' => $this->isi,
            'status' => $this->status,
            'creator' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'dokumen' => DokumenResource::collection($this->whenLoaded('dokumen')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
