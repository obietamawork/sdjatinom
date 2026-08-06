<?php

namespace App\Http\Requests\Admin;

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Enums\AchievementRecipientType;
use App\Enums\AchievementStatus;
use App\Http\Requests\Admin\Concerns\ValidatesContentImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAchievementRequest extends FormRequest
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
        'staf',
        'guru-dan-staf',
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
        $achievementId = $this->route('achievement')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('achievements', 'slug')->ignore($achievementId),
                Rule::notIn($this->forbiddenSlugs),
            ],
            'category' => ['required', Rule::in(array_map(fn ($case) => $case->value, AchievementCategory::cases()))],
            'level' => ['required', Rule::in(array_map(fn ($case) => $case->value, AchievementLevel::cases()))],
            'recipient_type' => ['required', Rule::in(array_map(fn ($case) => $case->value, AchievementRecipientType::cases()))],
            'recipient_name' => ['nullable', 'string', 'max:255'],
            'show_recipient_name' => ['nullable', 'boolean'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'achievement_date' => ['required', 'date'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(AchievementStatus::Draft->value, AchievementStatus::Published->value)],
            'is_featured' => ['nullable', 'boolean'],
            'is_public' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            ...$this->contentImageRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul prestasi wajib diisi.',
            'title.max' => 'Judul prestasi maksimal 255 karakter.',
            'slug.regex' => 'Format slug tidak valid. Gunakan huruf kecil dan tanda hubung.',
            'slug.unique' => 'Slug sudah digunakan oleh prestasi lain.',
            'slug.not_in' => 'Slug tidak boleh menggunakan kata cadangan sistem.',
            'category.required' => 'Kategori prestasi wajib dipilih.',
            'category.in' => 'Kategori prestasi tidak valid.',
            'level.required' => 'Tingkat prestasi wajib dipilih.',
            'level.in' => 'Tingkat prestasi tidak valid.',
            'recipient_type.required' => 'Jenis penerima wajib dipilih.',
            'recipient_type.in' => 'Jenis penerima tidak valid.',
            'recipient_name.max' => 'Nama penerima maksimal 255 karakter.',
            'show_recipient_name.boolean' => 'Nilai tampilkan nama tidak valid.',
            'organizer.max' => 'Penyelenggara maksimal 255 karakter.',
            'achievement_date.required' => 'Tanggal prestasi wajib diisi.',
            'achievement_date.date' => 'Format tanggal prestasi tidak valid.',
            'summary.max' => 'Ringkasan maksimal 500 karakter.',
            'description.max' => 'Deskripsi maksimal 5000 karakter.',
            'status.required' => 'Status prestasi wajib dipilih.',
            'status.in' => 'Status prestasi tidak valid.',
            'is_featured.boolean' => 'Nilai featured tidak valid.',
            'is_public.boolean' => 'Nilai tampil publik tidak valid.',
            'sort_order.integer' => 'Urutan harus berupa angka.',
            'sort_order.min' => 'Urutan minimal 0.',
            'sort_order.max' => 'Urutan maksimal 9999.',
            ...$this->contentImageMessages('foto prestasi'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'show_recipient_name' => $this->boolean('show_recipient_name'),
            'is_featured' => $this->boolean('is_featured'),
            'is_public' => $this->boolean('is_public'),
            'sort_order' => (int) $this->input('sort_order', 0),
        ]);
        $this->normalizeContentImageInput();
    }
}
