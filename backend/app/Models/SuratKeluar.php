<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratKeluar extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'surat_keluar';

    protected $fillable = [
        'nomor_urut', 'nomor_surat', 'tanggal', 'tahun', 'tujuan', 'perihal',
        'jenis_surat', 'penandatangan', 'kode_klasifikasi', 'isi', 'status',
        'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function dokumen(): MorphMany
    {
        return $this->morphMany(Dokumen::class, 'documentable');
    }
}
