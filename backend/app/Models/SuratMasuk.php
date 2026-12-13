<?php

namespace App\Models;

use App\Support\SuratStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratMasuk extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'surat_masuk';

    protected $fillable = [
        'nomor_agenda', 'nomor_surat', 'asal_surat', 'pengirim', 'tanggal_surat',
        'tanggal_diterima', 'perihal', 'isi_ringkas', 'indeks', 'kode',
        'is_rahasia', 'is_penting', 'is_rutin', 'sifat', 'status',
        'created_by', 'current_holder_id', 'tanggal_selesai', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'tanggal_diterima' => 'date',
            'tanggal_selesai' => 'date',
            'is_rahasia' => 'boolean',
            'is_penting' => 'boolean',
            'is_rutin' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function currentHolder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_holder_id');
    }

    public function disposisi(): HasOne
    {
        return $this->hasOne(Disposisi::class);
    }

    public function tahapan(): HasMany
    {
        return $this->hasMany(DisposisiTahapan::class);
    }

    public function penerima(): HasMany
    {
        return $this->hasMany(DisposisiPenerima::class);
    }

    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(TindakLanjut::class);
    }

    public function dokumen(): MorphMany
    {
        return $this->morphMany(Dokumen::class, 'documentable');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatSurat::class)->orderBy('created_at');
    }

    public function statusLabel(): string
    {
        return SuratStatus::label($this->status);
    }

    public function isAssignedTo(int $userId): bool
    {
        return $this->penerima()->where('kasi_id', $userId)->exists();
    }

    public function scopeVisibleTo($query, User $user)
    {
        if ($user->hasRole('kasi')) {
            return $query->whereHas('penerima', fn ($q) => $q->where('kasi_id', $user->id));
        }

        return $query;
    }
}
