<?php

namespace App\Http\Requests\Admin;

use App\Enums\GalleryAlbumStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGalleryAlbumRequest extends FormRequest
{
    protected array $forbiddenSlugs = [
        'admin',
        'login',
        'logout',
        'galeri-foto',
        'galeri-video',
        'up',
        'storage',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $albumId = $this->route('gallery_album')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('gallery_albums', 'slug')->ignore($albumId),
                Rule::notIn($this->forbiddenSlugs),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(GalleryAlbumStatus::Draft->value, GalleryAlbumStatus::Published->value)],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul album wajib diisi.',
            'title.max' => 'Judul album maksimal 255 karakter.',
            'slug.regex' => 'Format slug tidak valid. Gunakan huruf kecil dan tanda hubung.',
            'slug.unique' => 'Slug sudah digunakan oleh album lain.',
            'slug.not_in' => 'Slug tidak boleh menggunakan kata cadangan sistem.',
            'description.max' => 'Deskripsi maksimal 5000 karakter.',
            'status.required' => 'Status album wajib dipilih.',
            'status.in' => 'Status album tidak valid.',
            'is_featured.boolean' => 'Nilai featured tidak valid.',
            'sort_order.integer' => 'Urutan harus berupa angka.',
            'sort_order.min' => 'Urutan minimal 0.',
            'sort_order.max' => 'Urutan maksimal 9999.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_featured' => $this->boolean('is_featured'),
            'sort_order' => (int) $this->input('sort_order', 0),
        ]);
    }
}
