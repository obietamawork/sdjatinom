<?php

namespace App\Http\Requests\Admin;

use App\Enums\AnnouncementStatus;
use App\Http\Requests\Admin\Concerns\ValidatesContentImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAnnouncementRequest extends FormRequest
{
    use ValidatesContentImage;

    protected array $forbiddenSlugs = [
        'admin',
        'login',
        'logout',
        'halaman',
        'berita',
        'kategori',
        'pengumuman',
        'agenda',
        'up',
        'storage',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $announcementId = $this->route('announcement')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('announcements', 'slug')->ignore($announcementId),
                Rule::notIn($this->forbiddenSlugs),
            ],
            'summary' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'status' => ['required', Rule::in(AnnouncementStatus::Draft->value, AnnouncementStatus::Published->value)],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_pinned' => ['nullable', 'boolean'],
            ...$this->contentImageRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul pengumuman wajib diisi.',
            'title.max' => 'Judul pengumuman maksimal 255 karakter.',
            'slug.regex' => 'Format slug tidak valid. Gunakan huruf kecil dan tanda hubung.',
            'slug.unique' => 'Slug sudah digunakan oleh pengumuman lain.',
            'slug.not_in' => 'Slug tidak boleh menggunakan kata cadangan sistem.',
            'summary.max' => 'Ringkasan maksimal 500 karakter.',
            'content.required' => 'Konten pengumuman wajib diisi.',
            'status.required' => 'Status pengumuman wajib dipilih.',
            'status.in' => 'Status pengumuman tidak valid.',
            'starts_at.date' => 'Format tanggal mulai tidak valid.',
            'ends_at.date' => 'Format tanggal selesai tidak valid.',
            'ends_at.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai.',
            'is_pinned.boolean' => 'Nilai pinned tidak valid.',
            ...$this->contentImageMessages('foto utama pengumuman'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_pinned' => $this->boolean('is_pinned'),
        ]);
        $this->normalizeContentImageInput();
    }
}
