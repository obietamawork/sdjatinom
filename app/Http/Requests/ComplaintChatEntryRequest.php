<?php

namespace App\Http\Requests;

use App\Enums\ComplaintChatEntryAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ComplaintChatEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['nullable', 'required_without:action', 'prohibits:action', 'string', 'min:1', 'max:500'],
            'action' => ['nullable', 'required_without:message', 'string', Rule::in(ComplaintChatEntryAction::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required_without' => 'Pesan atau aksi wajib dipilih.',
            'message.prohibits' => 'Kirim pesan atau aksi, bukan keduanya sekaligus.',
            'message.max' => 'Pesan maksimal 500 karakter.',
            'action.required_without' => 'Pesan atau aksi wajib dipilih.',
            'action.in' => 'Aksi pengisian pengaduan tidak diizinkan.',
        ];
    }
}
