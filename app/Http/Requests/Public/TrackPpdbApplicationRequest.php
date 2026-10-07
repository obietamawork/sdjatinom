<?php

namespace App\Http\Requests\Public;

use App\Services\PublicTracking\TrackingTokenService;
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
        $tokenLength = app(TrackingTokenService::class)->length();

        return [
            'registration_number' => [
                'required', 'string', 'max:40',
                'regex:/^PPDB-[0-9]{4}-[0-9]{5}$/i',
            ],
            'tracking_token' => [
                'required', 'string', 'size:'.$tokenLength,
                'alpha_num',
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'registration_number.required' => 'Nomor pendaftaran wajib diisi.',
            'registration_number.regex' => 'Format nomor pendaftaran tidak valid.',
            'tracking_token.required' => 'Kode tracking wajib diisi.',
            'tracking_token.size' => 'Kode tracking tidak valid.',
            'tracking_token.alpha_num' => 'Kode tracking hanya boleh berisi huruf dan angka.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'registration_number' => strtoupper(trim((string) $this->input('registration_number'))),
            'tracking_token' => strtoupper(trim((string) $this->input('tracking_token'))),
        ]);
    }
}
