<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'school_name' => ['required', 'string', 'max:255'],
            'school_short_name' => ['nullable', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'principal_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'office_hours' => ['nullable', 'string', 'max:255'],
            'maps_url' => ['nullable', 'url', 'max:500'],
            'maps_embed_url' => ['nullable', 'url', 'max:1000', 'regex:/^https:\/\/www\.google\.com\/maps\/embed/i'],
            'facebook_url' => ['nullable', 'url', 'max:500'],
            'instagram_url' => ['nullable', 'url', 'max:500'],
            'youtube_url' => ['nullable', 'url', 'max:500'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'school_name.required' => 'Nama sekolah wajib diisi.',
            'school_name.max' => 'Nama sekolah maksimal 255 karakter.',
            'school_short_name.max' => 'Nama singkat maksimal 100 karakter.',
            'tagline.max' => 'Tagline maksimal 255 karakter.',
            'principal_name.max' => 'Nama kepala sekolah maksimal 255 karakter.',
            'address.max' => 'Alamat maksimal 2000 karakter.',
            'phone.max' => 'Telepon maksimal 50 karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'office_hours.max' => 'Jam layanan maksimal 255 karakter.',
            'maps_url.url' => 'URL Maps tidak valid.',
            'maps_url.max' => 'URL Maps maksimal 500 karakter.',
            'maps_embed_url.url' => 'URL sematan Maps tidak valid.',
            'maps_embed_url.max' => 'URL sematan Maps maksimal 1000 karakter.',
            'maps_embed_url.regex' => 'URL sematan harus berupa tautan sematan Google Maps (diawali https://www.google.com/maps/embed).',
            'facebook_url.url' => 'URL Facebook tidak valid.',
            'facebook_url.max' => 'URL Facebook maksimal 500 karakter.',
            'instagram_url.url' => 'URL Instagram tidak valid.',
            'instagram_url.max' => 'URL Instagram maksimal 500 karakter.',
            'youtube_url.url' => 'URL YouTube tidak valid.',
            'youtube_url.max' => 'URL YouTube maksimal 500 karakter.',
            'meta_description.max' => 'Meta deskripsi maksimal 255 karakter.',
            'footer_text.max' => 'Teks footer maksimal 2000 karakter.',
        ];
    }
}
