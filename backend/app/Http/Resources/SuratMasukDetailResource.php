<?php

namespace App\Http\Resources;

use App\Support\SuratStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

class SuratMasukDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $disposisi = $this->relationLoaded('disposisi') ? $this->disposisi : null;
        $tugasSaya = $this->relationLoaded('penerima')
            ? $this->penerima->firstWhere('kasi_id', $user?->id)
            : null;

        return array_merge((new SuratMasukResource($this->resource))->toArray($request), [
            'disposisi' => $disposisi === null ? null : [
                'id' => $this->disposisi->id,
                'indeks' => $this->disposisi->indeks,
                'kode' => $this->disposisi->kode,
                'is_rahasia' => $this->disposisi->is_rahasia,
                'is_penting' => $this->disposisi->is_penting,
                'is_rutin' => $this->disposisi->is_rutin,
                'tanggal_penyelesaian' => $this->disposisi->tanggal_penyelesaian?->toDateString(),
                'status' => $this->disposisi->status,
                'tahapan' => $this->disposisi->relationLoaded('tahapan')
                    ? $this->disposisi->tahapan->map(fn ($tahapan) => [
                        'id' => $tahapan->id,
                        'tahap' => $tahapan->tahap,
                        'nama_pengguna' => $tahapan->nama_pengguna,
                        'jabatan' => $tahapan->jabatan,
                        'instruksi' => $tahapan->instruksi,
                        'instruksi_khusus' => $tahapan->instruksi_khusus,
                        'metode' => $tahapan->metode,
                        'tenggat' => $tahapan->tenggat?->toDateString(),
                        'diteruskan_kepada' => $tahapan->diteruskan_kepada,
                        'kepada' => $tahapan->kepada,
                        'unit' => $tahapan->unit,
                        'tanggal_kembali' => $tahapan->tanggal_kembali?->toDateString(),
                        'status' => $tahapan->status,
                        'read_at' => $tahapan->read_at?->toIso8601String(),
                        'acted_at' => $tahapan->acted_at?->toIso8601String(),
                        'created_at' => $tahapan->created_at?->toIso8601String(),
                        'revisi' => $tahapan->relationLoaded('revisi')
                            ? $tahapan->revisi->map(fn ($revisi) => [
                                'id' => $revisi->id,
                                'nama_pengguna' => $revisi->nama_pengguna,
                                'instruksi_lama' => $revisi->instruksi_lama,
                                'instruksi_baru' => $revisi->instruksi_baru,
                                'catatan' => $revisi->catatan,
                                'created_at' => $revisi->created_at?->toIso8601String(),
                            ])
                            : [],
                    ])
                    : [],
            ],
            'penerima' => TugasResource::collection($this->whenLoaded('penerima')),
            'tugas_saya' => $tugasSaya ? new TugasResource($tugasSaya) : null,
            'dokumen' => DokumenResource::collection($this->whenLoaded('dokumen')),
            'riwayat' => $this->whenLoaded('riwayat', fn () => $this->riwayat->map(fn ($item) => [
                'id' => $item->id,
                'aksi' => $item->aksi,
                'nama_pengguna' => $item->nama_pengguna,
                'jabatan' => $item->jabatan,
                'status_dari' => $item->status_dari,
                'status_ke' => $item->status_ke,
                'status_ke_label' => $item->status_ke ? SuratStatus::label($item->status_ke) : null,
                'keterangan' => $item->keterangan,
                'metadata' => $item->metadata,
                'created_at' => $item->created_at?->toIso8601String(),
            ])),
            'permissions' => [
                'update' => $user ? Gate::forUser($user)->allows('update', $this->resource) : false,
                'forward_to_camat' => $user ? Gate::forUser($user)->allows('forwardToCamat', $this->resource) : false,
                'disposisi_camat' => $user ? Gate::forUser($user)->allows('disposisiCamat', $this->resource) : false,
                'disposisi_sekcam' => $user ? Gate::forUser($user)->allows('disposisiSekcam', $this->resource) : false,
                'remind' => $user ? Gate::forUser($user)->allows('remind', $this->resource) : false,
                'delete' => $user ? Gate::forUser($user)->allows('delete', $this->resource) : false,
            ],
        ]);
    }
}
