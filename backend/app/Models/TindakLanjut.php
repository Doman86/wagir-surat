<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TindakLanjut extends Model
{
    protected $table = 'tindak_lanjut';

    protected $fillable = [
        'disposisi_penerima_id', 'surat_masuk_id', 'user_id', 'hasil', 'catatan', 'status',
    ];

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(DisposisiPenerima::class, 'disposisi_penerima_id');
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
