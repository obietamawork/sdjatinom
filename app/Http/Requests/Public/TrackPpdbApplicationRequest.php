<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class TrackPpdbApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tracking_token' => ['required', 'string', 'min:12', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tracking_token.required' => 'Kode pelacakan wajib diisi.',
            'tracking_token.min' => 'Kode pelacakan terlalu pendek. Periksa kembali penulisannya.',
            'tracking_token.max' => 'Kode pelacakan terlalu panjang. Periksa kembali penulisannya.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tracking_token' => trim((string) $this->input('tracking_token')),
        ]);
    }
}
