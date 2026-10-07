<?php

namespace App\Http\Requests\Admin;

use App\Rules\ValidImageAltText;
use Illuminate\Foundation\Http\FormRequest;

class StoreGalleryPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.config('media.max_upload_kb')],
            'title' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['required', 'string', new ValidImageAltText],
            'caption' => ['nullable', 'string', 'max:2000'],
            'is_cover' => ['nullable', 'boolean'],
            'is_public' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Gambar wajib diunggah.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar maksimal '.round(config('media.max_upload_kb') / 1024).' MB.',
            'title.max' => 'Judul maksimal 255 karakter.',
            'caption.max' => 'Keterangan maksimal 2000 karakter.',
            'sort_order.integer' => 'Urutan harus berupa angka.',
            'sort_order.min' => 'Urutan minimal 0.',
            'sort_order.max' => 'Urutan maksimal 9999.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_cover' => $this->boolean('is_cover'),
            'is_public' => $this->boolean('is_public'),
            'sort_order' => (int) $this->input('sort_order', 0),
        ]);
    }
}
