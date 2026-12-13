<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SekcamDispositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $surat = $this->route('surat_masuk') ?? $this->route('surat');

        return $surat !== null && ($this->user()?->can('disposisiSekcam', $surat) ?? false);
    }

    public function rules(): array
    {
        return [
            'instruksi' => ['required', 'string', 'max:5000'],
            'kasi_ids' => ['required', 'array', 'min:1'],
            'kasi_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'instruksi_khusus' => ['nullable', 'array'],
            'instruksi_khusus.*' => ['nullable', 'string', 'max:2000'],
            'metode' => ['required', 'in:paralel,berurutan'],
            'tenggat' => ['nullable', 'date'],
            'unit' => ['nullable', 'string', 'max:150'],
            'tanggal_kembali' => ['nullable', 'date'],
        ];
    }
}
