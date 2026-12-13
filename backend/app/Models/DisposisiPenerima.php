<?php

namespace App\Models;

use App\Support\TugasStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class DisposisiPenerima extends Model
{
    protected $table = 'disposisi_penerima';

    protected $fillable = [
        'disposisi_id', 'disposisi_tahapan_id', 'surat_masuk_id', 'kasi_id',
        'instruksi_khusus', 'urutan', 'metode', 'status', 'tenggat',
        'confirmed_at', 'started_at', 'completed_at', 'hasil', 'catatan_hasil',
    ];

    protected function casts(): array
    {
        return [
            'tenggat' => 'date',
            'confirmed_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function disposisi(): BelongsTo
    {
        return $this->belongsTo(Disposisi::class);
    }

    public function tahapan(): BelongsTo
    {
        return $this->belongsTo(DisposisiTahapan::class, 'disposisi_tahapan_id');
    }

    public function suratMasuk(): BelongsTo
    {
        return $this->belongsTo(SuratMasuk::class);
    }

    public function kasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasi_id');
    }

    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(TindakLanjut::class);
    }

    public function dokumen(): MorphMany
    {
        return $this->morphMany(Dokumen::class, 'documentable');
    }

    public function statusLabel(): string
    {
        return TugasStatus::label($this->status);
    }
}
