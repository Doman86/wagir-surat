<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DokumenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kategori' => $this->kategori,
            'nama_asli' => $this->nama_asli,
            'mime' => $this->mime,
            'ukuran' => $this->ukuran,
            'versi' => $this->versi,
            'is_current' => $this->is_current,
            'uploaded_by' => $this->uploaded_by,
            'uploader' => $this->whenLoaded('uploader', fn () => $this->uploader?->name),
            'has_ocr' => $this->whenLoaded('ocr', fn () => $this->ocr !== null),
            'download_url' => route('dokumen.unduh', ['dokumen' => $this->id]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
