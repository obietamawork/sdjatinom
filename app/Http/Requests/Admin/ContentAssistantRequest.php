<?php

namespace App\Http\Requests\Admin;

use App\Services\Ai\Features\ContentAssistantService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContentAssistantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(ContentAssistantService::ACTIONS)],
            'text' => ['required', 'string', 'min:10', 'max:6000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.required' => 'Jenis bantuan wajib dipilih.',
            'action.in' => 'Jenis bantuan tidak tersedia.',
            'text.required' => 'Teks wajib diisi.',
            'text.min' => 'Teks minimal 10 karakter.',
            'text.max' => 'Teks maksimal 6000 karakter.',
        ];
    }
}
