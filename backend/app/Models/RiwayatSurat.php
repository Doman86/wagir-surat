<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatSurat extends Model
{
    public $timestamps = false;

    protected $table = 'riwayat_surat';

    protected $fillable = [
        'surat_masuk_id', 'user_id', 'nama_pengguna', 'jabatan', 'aksi',
        'status_dari', 'status_ke', 'keterangan', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function suratMasuk(): BelongsTo
    {
        return $this->belongsTo(SuratMasuk::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
