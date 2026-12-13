<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArsipResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'dokumen_id' => $this->dokumen_id,
            'judul' => $this->judul,
            'kategori' => $this->kategori,
            'nomor_surat' => $this->nomor_surat,
            'nomor_agenda' => $this->nomor_agenda,
            'pengirim' => $this->pengirim,
            'tujuan' => $this->tujuan,
            'perihal' => $this->perihal,
            'tanggal' => $this->tanggal?->toDateString(),
            'dokumen' => $this->whenLoaded('dokumen', fn () => new DokumenResource($this->dokumen)),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
