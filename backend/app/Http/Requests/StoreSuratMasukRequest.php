<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSuratMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\SuratMasuk::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'nomor_surat' => ['nullable', 'string', 'max:150'],
            'asal_surat' => ['required', 'string', 'max:150'],
            'pengirim' => ['nullable', 'string', 'max:150'],
            'tanggal_surat' => ['required', 'date'],
            'tanggal_diterima' => ['required', 'date', 'after_or_equal:tanggal_surat'],
            'perihal' => ['required', 'string', 'max:255'],
            'isi_ringkas' => ['nullable', 'string', 'max:5000'],
            'indeks' => ['nullable', 'string', 'max:100'],
            'kode' => ['nullable', 'string', 'max:100'],
            'is_rahasia' => ['boolean'],
            'is_penting' => ['boolean'],
            'is_rutin' => ['boolean'],
            'sifat' => ['required', 'in:biasa,penting,segera,rahasia'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'dokumen' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
