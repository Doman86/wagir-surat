<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompleteTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tugas = $this->route('tugas');

        return $tugas !== null && ($this->user()?->can('act', $tugas) ?? false);
    }

    public function rules(): array
    {
        return [
            'hasil' => ['required', 'string', 'max:5000'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'dokumen' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
