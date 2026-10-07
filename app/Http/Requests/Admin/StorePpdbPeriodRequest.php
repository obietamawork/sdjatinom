<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePpdbPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('ppdb_periods', 'name')
                    ->where('school_year', $this->input('school_year')),
            ],
            'school_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'description' => ['nullable', 'string', 'max:5000'],
            'requirements' => ['required', 'string', 'max:5000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama periode wajib diisi.',
            'name.unique' => 'Nama periode sudah digunakan pada tahun ajaran tersebut.',
            'school_year.required' => 'Tahun ajaran wajib diisi.',
            'school_year.regex' => 'Tahun ajaran harus menggunakan format 2026/2027.',
            'requirements.required' => 'Persyaratan PPDB wajib diisi.',
            'starts_at.required' => 'Waktu mulai wajib diisi.',
            'ends_at.required' => 'Waktu selesai wajib diisi.',
            'ends_at.after' => 'Waktu selesai harus setelah waktu mulai.',
            'quota.min' => 'Kuota minimal 1 siswa.',
        ];
    }
}
