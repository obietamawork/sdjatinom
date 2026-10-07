<?php

namespace App\Http\Requests\Admin;

use App\Enums\ComplaintStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateComplaintStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ComplaintStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function status(): ComplaintStatus
    {
        return ComplaintStatus::from($this->validated('status'));
    }
}
