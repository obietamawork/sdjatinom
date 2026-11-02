<?php

namespace App\Http\Requests\Public;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintSubmissionType;
use App\Http\Requests\Public\Concerns\RejectsHoneypot;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreComplaintRequest extends FormRequest
{
    use RejectsHoneypot;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'submission_type' => ['required', Rule::enum(ComplaintSubmissionType::class)],
            'is_anonymous' => ['required', 'boolean'],
            'name' => [Rule::requiredIf(fn () => ! $this->boolean('is_anonymous')), 'nullable', 'string', 'max:150'],
            'contact' => ['nullable', 'email:rfc', 'max:150'],
            'category' => ['required', Rule::enum(ComplaintCategory::class)],
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'chronology' => ['required', 'string', 'min:20', 'max:5000'],
            'attachment' => [
                'nullable',
                'file',
                File::types(config('complaints.attachments.allowed_extensions', ['pdf', 'jpg', 'jpeg', 'png', 'webp']))
                    ->max((int) config('complaints.attachments.max_size_kb', 8192)),
            ],
            'acknowledgement' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'submission_type.enum' => 'Jenis masukan tidak valid.',
            'is_anonymous.boolean' => 'Pilihan identitas tidak valid.',
            'name.required' => 'Nama wajib diisi jika laporan tidak anonim.',
            'contact.email' => 'Alamat email tindak lanjut tidak valid.',
            'category.enum' => 'Kategori laporan tidak valid.',
            'title.min' => 'Judul minimal 5 karakter.',
            'chronology.min' => 'Kronologi minimal 20 karakter agar dapat ditindaklanjuti.',
            'chronology.max' => 'Kronologi maksimal 5.000 karakter.',
            'attachment.file' => 'Lampiran harus berupa berkas yang valid.',
            'attachment.mimes' => 'Lampiran harus berformat PDF, JPG, JPEG, PNG, atau WebP.',
            'attachment.max' => 'Ukuran lampiran maksimal '.round(config('complaints.attachments.max_size_kb', 8192) / 1024).' MB.',
            'acknowledgement.accepted' => 'Anda harus menyetujui pernyataan sebelum mengirim laporan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'submission_type' => 'jenis masukan',
            'is_anonymous' => 'pilihan identitas',
            'name' => 'nama',
            'contact' => 'email tindak lanjut',
            'category' => 'kategori',
            'title' => 'judul',
            'chronology' => 'kronologi',
            'attachment' => 'lampiran',
        ];
    }
}
