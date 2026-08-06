<?php

namespace App\Http\Requests\Admin;

use App\Enums\DownloadCategory;
use App\Enums\DownloadStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDownloadRequest extends FormRequest
{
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
        'staf',
        'guru-dan-staf',
        'fasilitas',
        'prestasi',
        'unduhan',
        'pengaturan',
        'dashboard',
        'up',
        'storage',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $downloadId = $this->route('download');
        $maxKb = config('downloads.max_kb', 10240);

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('downloads', 'slug')->ignore($downloadId),
                Rule::notIn($this->forbiddenSlugs),
            ],
            'category' => ['required', Rule::in(array_map(fn ($case) => $case->value, DownloadCategory::cases()))],
            'description' => ['nullable', 'string', 'max:5000'],
            'file' => [
                'nullable',
                'file',
                'max:'.$maxKb,
                function ($attribute, $value, $fail) {
                    $extension = strtolower($value->getClientOriginalExtension());
                    $allowed = config('downloads.allowed_extensions', []);

                    if (! in_array($extension, $allowed)) {
                        $fail('Jenis file tidak diizinkan. Format yang diterima: '.implode(', ', $allowed).'.');

                        return;
                    }

                    $mime = $value->getMimeType();
                    $allowedMimes = config('downloads.allowed_mimes', []);

                    if (! in_array($mime, $allowedMimes)) {
                        $fail('Tipe file tidak sesuai. File tampaknya tidak valid atau rusak.');

                        return;
                    }

                    // Reject macro-enabled Office documents
                    if (in_array($extension, ['docm', 'xlsm', 'pptm'])) {
                        $fail('Dokumen dengan macro tidak diizinkan.');

                        return;
                    }

                    // Reject executable files
                    if (in_array($extension, ['exe', 'com', 'bat', 'cmd', 'sh', 'jar', 'apk', 'dmg', 'iso'])) {
                        $fail('File executable atau installer tidak diizinkan.');

                        return;
                    }
                },
            ],
            'status' => ['required', Rule::in(DownloadStatus::Draft->value, DownloadStatus::Published->value)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        $allowedExtensions = implode(', ', config('downloads.allowed_extensions', []));
        $maxKb = config('downloads.max_kb', 10240);
        $maxMb = round($maxKb / 1024, 1);

        return [
            'title.required' => 'Judul unduhan wajib diisi.',
            'title.max' => 'Judul unduhan maksimal 255 karakter.',
            'slug.regex' => 'Format slug tidak valid. Gunakan huruf kecil dan tanda hubung.',
            'slug.unique' => 'Slug sudah digunakan oleh unduhan lain.',
            'slug.not_in' => 'Slug tidak boleh menggunakan kata cadangan sistem.',
            'category.required' => 'Kategori unduhan wajib dipilih.',
            'category.in' => 'Kategori unduhan tidak valid.',
            'description.max' => 'Deskripsi maksimal 5000 karakter.',
            'file.max' => 'Ukuran file maksimal '.$maxMb.' MB.',
            'file.file' => 'File tidak valid.',
            'status.required' => 'Status unduhan wajib dipilih.',
            'status.in' => 'Status unduhan tidak valid.',
            'sort_order.integer' => 'Urutan harus berupa angka.',
            'sort_order.min' => 'Urutan minimal 0.',
            'sort_order.max' => 'Urutan maksimal 9999.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sort_order' => (int) $this->input('sort_order', 0),
        ]);
    }
}
