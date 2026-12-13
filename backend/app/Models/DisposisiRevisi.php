<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisposisiRevisi extends Model
{
    protected $table = 'disposisi_revisi';

    public $timestamps = false;

    protected $fillable = [
        'disposisi_tahapan_id', 'user_id', 'nama_pengguna',
        'instruksi_lama', 'instruksi_baru', 'catatan',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function tahapan(): BelongsTo
    {
        return $this->belongsTo(DisposisiTahapan::class, 'disposisi_tahapan_id');
    }
}
