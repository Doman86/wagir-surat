<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CamatDispositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $surat = $this->route('surat_masuk') ?? $this->route('surat');

        return $surat !== null && ($this->user()?->can('disposisiCamat', $surat) ?? false);
    }

    public function rules(): array
    {
        return [
            'instruksi' => ['required', 'string', 'max:5000'],
            'tenggat' => ['nullable', 'date'],
            'diteruskan_kepada' => ['nullable', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:150'],
            'tanggal_kembali' => ['nullable', 'date'],
            'teruskan' => ['boolean'],
            'catatan_revisi' => ['nullable', 'string', 'max:500'],
        ];
    }
}
