<?php

namespace App\Http\Requests\Admin;

use App\Enums\GalleryVideoStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGalleryVideoRequest extends FormRequest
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
        $videoId = $this->route('gallery_video')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('gallery_videos', 'slug')->ignore($videoId),
                Rule::notIn($this->forbiddenSlugs),
            ],
            'youtube_url' => ['required', 'string'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(GalleryVideoStatus::Draft->value, GalleryVideoStatus::Published->value)],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul video wajib diisi.',
            'title.max' => 'Judul video maksimal 255 karakter.',
            'slug.regex' => 'Format slug tidak valid. Gunakan huruf kecil dan tanda hubung.',
            'slug.unique' => 'Slug sudah digunakan oleh video lain.',
            'slug.not_in' => 'Slug tidak boleh menggunakan kata cadangan sistem.',
            'youtube_url.required' => 'URL YouTube wajib diisi.',
            'description.max' => 'Deskripsi maksimal 5000 karakter.',
            'status.required' => 'Status video wajib dipilih.',
            'status.in' => 'Status video tidak valid.',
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
