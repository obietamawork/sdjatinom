<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreComplaintFollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'min:3', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'note.required' => 'Catatan tindak lanjut wajib diisi.',
            'note.min' => 'Catatan tindak lanjut minimal 3 karakter.',
            'note.max' => 'Catatan tindak lanjut maksimal 5.000 karakter.',
        ];
    }
}
