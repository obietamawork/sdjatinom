<?php

namespace App\Http\Requests\Admin;

use App\Enums\PostStatus;
use App\Http\Requests\Admin\Concerns\ValidatesContentImage;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePostRequest extends FormRequest
{
    use ValidatesContentImage;

    protected array $forbiddenSlugs = [
        'admin',
        'login',
        'logout',
        'halaman',
        'berita',
        'kategori',
        'up',
        'storage',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $postId = $this->route('post')?->id;
        $currentCategoryId = $this->route('post')?->category_id;

        $allowedCategoryIds = Category::where('is_active', true)
            ->pluck('id')
            ->push($currentCategoryId)
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        return [
            'category_id' => [
                'required',
                'integer',
                Rule::in($allowedCategoryIds),
            ],
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('posts', 'slug')->ignore($postId),
                Rule::notIn($this->forbiddenSlugs),
            ],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'status' => ['required', Rule::in(PostStatus::Draft->value, PostStatus::Published->value)],
            'is_featured' => ['nullable', 'boolean'],
            ...$this->contentImageRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid atau tidak aktif.',
            'title.required' => 'Judul berita wajib diisi.',
            'title.max' => 'Judul berita maksimal 255 karakter.',
            'slug.regex' => 'Format slug tidak valid. Gunakan huruf kecil dan tanda hubung.',
            'slug.unique' => 'Slug sudah digunakan oleh berita lain.',
            'slug.not_in' => 'Slug tidak boleh menggunakan kata cadangan sistem.',
            'excerpt.max' => 'Ringkasan maksimal 500 karakter.',
            'content.required' => 'Konten berita wajib diisi.',
            'status.required' => 'Status berita wajib dipilih.',
            'status.in' => 'Status berita tidak valid.',
            'is_featured.boolean' => 'Nilai unggulan tidak valid.',
            ...$this->contentImageMessages('foto utama berita'),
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
