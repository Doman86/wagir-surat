<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $surat = $this->route('surat_masuk') ?? $this->route('surat');

        return $surat !== null && ($this->user()?->can('remind', $surat) ?? false);
    }

    public function rules(): array
    {
        return [
            'pesan' => ['required', 'string', 'max:1000'],
            'user_id' => ['nullable', 'exists:users,id'],
        ];
    }
}
