<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DisposisiTahapan extends Model
{
    protected $table = 'disposisi_tahapan';

    protected $fillable = [
        'disposisi_id', 'surat_masuk_id', 'tahap', 'user_id', 'nama_pengguna',
        'jabatan', 'instruksi', 'instruksi_khusus', 'metode', 'tenggat',
        'diteruskan_kepada', 'kepada', 'unit', 'tanggal_kembali', 'status',
        'read_at', 'acted_at',
    ];

    protected function casts(): array
    {
        return [
            'instruksi_khusus' => 'array',
            'tenggat' => 'date',
            'tanggal_kembali' => 'date',
            'read_at' => 'datetime',
            'acted_at' => 'datetime',
        ];
    }

    public function disposisi(): BelongsTo
    {
        return $this->belongsTo(Disposisi::class);
    }

    public function suratMasuk(): BelongsTo
    {
        return $this->belongsTo(SuratMasuk::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function penerima(): HasMany
    {
        return $this->hasMany(DisposisiPenerima::class);
    }

    public function revisi(): HasMany
    {
        return $this->hasMany(DisposisiRevisi::class)->orderBy('id');
    }
}
