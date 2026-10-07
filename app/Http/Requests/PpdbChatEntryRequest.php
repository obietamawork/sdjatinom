<?php

namespace App\Http\Requests;

use App\Enums\PpdbChatEntryAction;
use App\Enums\PpdbDocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class PpdbChatEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $extensions = config('ppdb.documents.allowed_extensions', ['pdf', 'jpg', 'jpeg', 'png', 'webp']);
        $maxSize = (int) config('ppdb.documents.max_size_kb', 8192);

        return [
            'message' => ['nullable', 'required_without_all:action,document', 'prohibits:action,document,document_type', 'string', 'min:1', 'max:500'],
            'action' => ['nullable', 'required_without_all:message,document', 'prohibits:message,document,document_type', 'string', Rule::in(PpdbChatEntryAction::values())],
            'document' => ['nullable', 'required_without_all:message,action', 'prohibits:message,action', 'file', File::types($extensions)->max($maxSize)],
            'document_type' => ['nullable', 'required_with:document', 'prohibits:message,action', Rule::in(array_map(fn (PpdbDocumentType $type) => $type->value, PpdbDocumentType::cases()))],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required_without_all' => 'Pesan, aksi, atau dokumen wajib diberikan.',
            'message.prohibits' => 'Kirim satu jenis masukan saja.',
            'message.max' => 'Pesan maksimal 500 karakter.',
            'action.required_without_all' => 'Pesan, aksi, atau dokumen wajib diberikan.',
            'action.prohibits' => 'Kirim satu jenis masukan saja.',
            'action.in' => 'Aksi pengisian PPDB tidak diizinkan.',
            'document.required_without_all' => 'Pesan, aksi, atau dokumen wajib diberikan.',
            'document.prohibits' => 'Kirim satu jenis masukan saja.',
            'document.file' => 'Dokumen harus berupa berkas yang valid.',
            'document_type.required_with' => 'Jenis dokumen wajib disertakan.',
            'document_type.in' => 'Jenis dokumen tidak diizinkan.',
        ];
    }
}
