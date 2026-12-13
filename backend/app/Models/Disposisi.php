<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Disposisi extends Model
{
    protected $table = 'disposisi';

    protected $fillable = [
        'surat_masuk_id', 'indeks', 'kode', 'is_rahasia', 'is_penting',
        'is_rutin', 'tanggal_penyelesaian', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_rahasia' => 'boolean',
            'is_penting' => 'boolean',
            'is_rutin' => 'boolean',
            'tanggal_penyelesaian' => 'date',
        ];
    }

    public function suratMasuk(): BelongsTo
    {
        return $this->belongsTo(SuratMasuk::class);
    }

    public function tahapan(): HasMany
    {
        return $this->hasMany(DisposisiTahapan::class)->orderBy('id');
    }

    public function penerima(): HasMany
    {
        return $this->hasMany(DisposisiPenerima::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tahap(string $tahap): ?DisposisiTahapan
    {
        return $this->tahapan->firstWhere('tahap', $tahap);
    }
}
