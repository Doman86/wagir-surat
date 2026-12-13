<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OcrResult extends Model
{
    public $timestamps = false;

    protected $table = 'ocr_results';

    protected $fillable = ['dokumen_id', 'text', 'engine', 'language', 'confidence'];

    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'created_at' => 'datetime',
        ];
    }

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class);
    }
}
