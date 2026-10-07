<?php

namespace App\Http\Requests\Admin;

use App\Enums\AiErrorCategory;
use App\Enums\AiFeature;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterAiUsageLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'feature' => ['nullable', Rule::in(array_column(AiFeature::cases(), 'value'))],
            'status' => ['nullable', Rule::in(['success', 'error'])],
            'error_category' => ['nullable', Rule::in(array_column(AiErrorCategory::cases(), 'value'))],
            'model' => ['nullable', 'string', 'max:180'],
            'fallback_used' => ['nullable', Rule::in(['0', '1'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }

    public function messages(): array
    {
        return [
            'feature.in' => 'Fitur AI tidak valid.',
            'status.in' => 'Status penggunaan tidak valid.',
            'error_category.in' => 'Kategori error tidak valid.',
            'fallback_used.in' => 'Filter fallback tidak valid.',
            'date_from.date_format' => 'Tanggal awal tidak valid.',
            'date_to.date_format' => 'Tanggal akhir tidak valid.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }
}
