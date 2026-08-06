<?php

namespace App\Http\Requests\Admin;

use App\Enums\AgendaStatus;
use App\Http\Requests\Admin\Concerns\ValidatesContentImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAgendaRequest extends FormRequest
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
        'guru',
        'fasilitas',
        'prestasi',
        'unduhan',
        'up',
        'storage',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $agendaId = $this->route('agenda')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('agendas', 'slug')->ignore($agendaId),
                Rule::notIn($this->forbiddenSlugs),
            ],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['required', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(AgendaStatus::Draft->value, AgendaStatus::Published->value)],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_featured' => ['nullable', 'boolean'],
            ...$this->contentImageRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul agenda wajib diisi.',
            'title.max' => 'Judul agenda maksimal 255 karakter.',
            'slug.regex' => 'Format slug tidak valid. Gunakan huruf kecil dan tanda hubung.',
            'slug.unique' => 'Slug sudah digunakan oleh agenda lain.',
            'slug.not_in' => 'Slug tidak boleh menggunakan kata cadangan sistem.',
            'summary.max' => 'Ringkasan maksimal 500 karakter.',
            'description.required' => 'Deskripsi agenda wajib diisi.',
            'location.max' => 'Lokasi maksimal 255 karakter.',
            'status.required' => 'Status agenda wajib dipilih.',
            'status.in' => 'Status agenda tidak valid.',
            'starts_at.required' => 'Waktu mulai wajib diisi.',
            'starts_at.date' => 'Format waktu mulai tidak valid.',
            'ends_at.date' => 'Format waktu selesai tidak valid.',
            'ends_at.after_or_equal' => 'Waktu selesai harus setelah atau sama dengan waktu mulai.',
            'is_featured.boolean' => 'Nilai featured tidak valid.',
            ...$this->contentImageMessages('foto utama agenda'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_featured' => $this->boolean('is_featured'),
        ]);
        $this->normalizeContentImageInput();
    }
}
