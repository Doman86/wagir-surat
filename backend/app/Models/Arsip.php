<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Arsip extends Model
{
    protected $table = 'arsip';

    protected $fillable = [
        'dokumen_id', 'judul', 'kategori', 'nomor_surat', 'nomor_agenda',
        'pengirim', 'tujuan', 'perihal', 'tanggal', 'search_text', 'created_by',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeVisibleTo($query, User $user)
    {
        if (! $user->hasRole('kasi')) {
            return $query;
        }

        $suratIds = SuratMasuk::query()
            ->whereHas('penerima', fn ($q) => $q->where('kasi_id', $user->id))
            ->pluck('id');
        $tugasIds = DisposisiPenerima::query()
            ->where('kasi_id', $user->id)
            ->pluck('id');

        return $query->whereHas('dokumen', function ($q) use ($suratIds, $tugasIds) {
            $q->where(function ($q) use ($suratIds) {
                $q->where('documentable_type', SuratMasuk::class)
                    ->whereIn('documentable_id', $suratIds);
            })->orWhere(function ($q) use ($tugasIds) {
                $q->where('documentable_type', DisposisiPenerima::class)
                    ->whereIn('documentable_id', $tugasIds);
            });
        });
    }
}
