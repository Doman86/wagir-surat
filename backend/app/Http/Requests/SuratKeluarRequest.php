<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SuratKeluarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission($this->isMethod('post') ? 'surat_keluar.create' : 'surat_keluar.update') ?? false;
    }

    public function rules(): array
    {
        $surat = $this->route('surat_keluar');

        return [
            'nomor_surat' => [
                'nullable', 'string', 'max:150',
                Rule::unique('surat_keluar', 'nomor_surat')->ignore($surat?->id),
            ],
            'tanggal' => ['required', 'date'],
            'tujuan' => ['required', 'string', 'max:150'],
            'perihal' => ['required', 'string', 'max:255'],
            'jenis_surat' => ['nullable', 'string', 'max:100'],
            'penandatangan' => ['nullable', 'string', 'max:150'],
            'kode_klasifikasi' => ['nullable', 'string', 'max:100'],
            'isi' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', 'in:draft,final'],
            'dokumen' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
