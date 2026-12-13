<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Dokumen extends Model
{
    protected $table = 'dokumen';

    protected $fillable = [
        'documentable_type', 'documentable_id', 'kategori', 'nama_asli', 'path',
        'mime', 'ukuran', 'versi', 'hash', 'uploaded_by', 'is_current',
    ];

    protected function casts(): array
    {
        return [
            'ukuran' => 'integer',
            'versi' => 'integer',
            'is_current' => 'boolean',
        ];
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function arsip(): HasOne
    {
        return $this->hasOne(Arsip::class);
    }

    public function ocr(): HasOne
    {
        return $this->hasOne(OcrResult::class);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }
}
