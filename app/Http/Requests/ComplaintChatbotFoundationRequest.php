<?php

namespace App\Http\Requests;

use App\Enums\ComplaintChatAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ComplaintChatbotFoundationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => [
                'nullable', 'required_without:action', 'prohibits:action', 'string', 'min:3',
                'max:'.config('ai.chatbot_foundations.max_message_characters', 500),
            ],
            'action' => [
                'nullable', 'required_without:message', 'string',
                Rule::in(ComplaintChatAction::values()),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required_without' => 'Pesan atau aksi wajib dipilih.',
            'message.prohibits' => 'Kirim pesan atau aksi, bukan keduanya sekaligus.',
            'message.min' => 'Pesan minimal 3 karakter.',
            'message.max' => 'Pesan maksimal 500 karakter.',
            'action.required_without' => 'Pesan atau aksi wajib dipilih.',
            'action.in' => 'Aksi pengaduan tidak diizinkan.',
        ];
    }
}
