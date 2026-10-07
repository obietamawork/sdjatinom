<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Rules\ValidImageAltText;

trait ValidatesContentImage
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function contentImageRules(bool $requireAltWithImage = true): array
    {
        return [
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.config('media.max_upload_kb')],
            'image_alt_text' => [
                $requireAltWithImage ? 'required_with:image' : 'nullable',
                'nullable',
                'string',
                new ValidImageAltText,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function contentImageMessages(string $label = 'gambar'): array
    {
        return [
            'image.file' => 'File '.$label.' tidak valid.',
            'image.mimes' => 'Format '.$label.' harus JPG, JPEG, PNG, atau WebP.',
            'image.mimetypes' => 'Jenis file '.$label.' tidak valid.',
            'image.max' => 'Ukuran '.$label.' maksimal '.round(config('media.max_upload_kb') / 1024).' MB.',
            'image_alt_text.required_with' => 'Teks alternatif wajib diisi saat mengunggah '.$label.'.',
            'image_alt_text.string' => 'Teks alternatif '.$label.' harus berupa teks.',
        ];
    }

    protected function normalizeContentImageInput(): void
    {
        $this->merge([
            'image_alt_text' => ValidImageAltText::normalize($this->input('image_alt_text')),
        ]);
    }
}
