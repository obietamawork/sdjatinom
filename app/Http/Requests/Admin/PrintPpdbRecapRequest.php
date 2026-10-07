<?php

namespace App\Http\Requests\Admin;

use App\Enums\PpdbApplicantStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrintPpdbRecapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'period_id' => ['nullable', 'integer', 'exists:ppdb_periods,id'],
            'status' => ['nullable', Rule::enum(PpdbApplicantStatus::class)],
            'search' => ['nullable', 'string', 'max:150'],
        ];
    }
}
