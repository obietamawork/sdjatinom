<?php

namespace App\Http\Requests\Admin;

use App\Enums\PpdbApplicantStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePpdbApplicantStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $applicant = $this->route('applicant');
        $allowed = $applicant?->status?->allowedAdminTransitions() ?? [];

        return [
            'status' => ['required', Rule::in(array_map(fn ($status) => $status->value, $allowed))],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function status(): PpdbApplicantStatus
    {
        return PpdbApplicantStatus::from((string) $this->validated('status'));
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status baru wajib dipilih.',
            'status.in' => 'Perubahan status tersebut tidak diizinkan.',
            'note.max' => 'Catatan maksimal 2.000 karakter.',
        ];
    }
}
