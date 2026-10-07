<?php

namespace App\Http\Requests\Admin;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Enums\ComplaintSubmissionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:180'],
            'status' => ['nullable', Rule::enum(ComplaintStatus::class)],
            'submission_type' => ['nullable', Rule::enum(ComplaintSubmissionType::class)],
            'category' => ['nullable', Rule::enum(ComplaintCategory::class)],
        ];
    }
}
