<?php

namespace App\Http\Requests\Admin;

use App\Enums\PageStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePageRequest extends FormRequest
{
    protected array $forbiddenSlugs = [
        'admin',
        'login',
        'logout',
        'up',
        'storage',
        'halaman',
        'berita',
        'kategori',
        'pengumuman',
        'agenda',
        'guru',
        'fasilitas',
        'prestasi',
        'unduhan',
        'galeri-foto',
        'galeri-video',
        'profil-sekolah',
        'sejarah-sekolah',
        'visi-misi',
        'struktur-organisasi',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $pageId = $this->route('page')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('pages', 'slug')->ignore($pageId),
                Rule::notIn($this->forbiddenSlugs),
            ],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'status' => ['required', Rule::in(PageStatus::Draft->value, PageStatus::Published->value)],
            'show_in_navigation' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul halaman wajib diisi.',
            'title.max' => 'Judul halaman maksimal 255 karakter.',
            'slug.regex' => 'Format slug tidak valid. Gunakan huruf kecil dan tanda hubung.',
            'slug.unique' => 'Slug sudah digunakan oleh halaman lain.',
            'slug.not_in' => 'Slug tidak boleh menggunakan kata cadangan sistem.',
            'excerpt.max' => 'Ringkasan maksimal 500 karakter.',
            'content.required' => 'Konten halaman wajib diisi.',
            'status.required' => 'Status halaman wajib dipilih.',
            'status.in' => 'Status halaman tidak valid.',
            'show_in_navigation.boolean' => 'Nilai tampilkan navigasi tidak valid.',
            'sort_order.integer' => 'Urutan navigasi harus berupa angka.',
            'sort_order.min' => 'Urutan navigasi minimal 0.',
            'sort_order.max' => 'Urutan navigasi maksimal 9999.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->boolean('show_in_navigation')) {
            $this->merge([
                'show_in_navigation' => true,
            ]);
        } else {
            $this->merge([
                'show_in_navigation' => false,
            ]);
        }

        if ($this->input('sort_order') === null) {
            $this->merge([
                'sort_order' => 0,
            ]);
        }
    }
}
