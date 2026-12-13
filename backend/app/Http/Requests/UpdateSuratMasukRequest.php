<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSuratMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        $surat = $this->route('surat_masuk') ?? $this->route('surat');

        return $surat !== null && ($this->user()?->can('update', $surat) ?? false);
    }

    public function rules(): array
    {
        return [
            'nomor_surat' => ['nullable', 'string', 'max:150'],
            'asal_surat' => ['sometimes', 'required', 'string', 'max:150'],
            'pengirim' => ['nullable', 'string', 'max:150'],
            'tanggal_surat' => ['sometimes', 'required', 'date'],
            'tanggal_diterima' => ['sometimes', 'required', 'date'],
            'perihal' => ['sometimes', 'required', 'string', 'max:255'],
            'isi_ringkas' => ['nullable', 'string', 'max:5000'],
            'indeks' => ['nullable', 'string', 'max:100'],
            'kode' => ['nullable', 'string', 'max:100'],
            'is_rahasia' => ['boolean'],
            'is_penting' => ['boolean'],
            'is_rutin' => ['boolean'],
            'sifat' => ['sometimes', 'required', 'in:biasa,penting,segera,rahasia'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
