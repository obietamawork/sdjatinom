<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class SubmitPpdbApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['consent' => ['required', 'accepted']];
    }

    public function messages(): array
    {
        return [
            'consent.required' => 'Persetujuan wajib diberikan sebelum mengirim pendaftaran.',
            'consent.accepted' => 'Persetujuan wajib diberikan sebelum mengirim pendaftaran.',
        ];
    }
}
