<?php

namespace App\Http\Requests\Admin;

use App\Rules\ValidImageAltText;
use Illuminate\Foundation\Http\FormRequest;

class StoreHeroSlideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'button_label' => ['nullable', 'string', 'max:80', 'required_with:button_url'],
            'button_url' => ['nullable', 'string', 'max:255', 'required_with:button_label'],
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.config('media.max_upload_kb')],
            'image_alt_text' => ['required', 'string', new ValidImageAltText],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul slide wajib diisi.',
            'title.max' => 'Judul slide maksimal 255 karakter.',
            'subtitle.max' => 'Subjudul maksimal 300 karakter.',
            'button_label.required_with' => 'Label tombol wajib diisi saat URL tombol diisi.',
            'button_label.max' => 'Label tombol maksimal 80 karakter.',
            'button_url.required_with' => 'URL tombol wajib diisi saat label tombol diisi.',
            'button_url.max' => 'URL tombol maksimal 255 karakter.',
            'image.required' => 'Gambar carousel wajib diunggah.',
            'image.mimes' => 'Format gambar carousel harus JPG, JPEG, PNG, atau WebP.',
            'image.mimetypes' => 'Jenis file gambar carousel tidak valid.',
            'image.max' => 'Ukuran gambar carousel maksimal '.round(config('media.max_upload_kb') / 1024).' MB.',
            'image_alt_text.required' => 'Teks alternatif gambar wajib diisi.',
            'sort_order.integer' => 'Urutan harus berupa angka.',
            'sort_order.min' => 'Urutan minimal 0.',
            'sort_order.max' => 'Urutan maksimal 9999.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'sort_order' => (int) $this->input('sort_order', 0),
            'image_alt_text' => ValidImageAltText::normalize($this->input('image_alt_text')),
        ]);
    }
}
