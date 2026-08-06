<?php

namespace App\Http\Requests\Admin;

use App\Enums\FacilityCondition;
use App\Enums\FacilityType;
use App\Http\Requests\Admin\Concerns\ValidatesContentImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFacilityRequest extends FormRequest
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
        $facilityId = $this->route('facility')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('facilities', 'slug')->ignore($facilityId),
                Rule::notIn($this->forbiddenSlugs),
            ],
            'type' => ['required', Rule::in(array_map(fn ($case) => $case->value, FacilityType::cases()))],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'condition' => ['required', Rule::in(array_map(fn ($case) => $case->value, FacilityCondition::cases()))],
            'is_active' => ['nullable', 'boolean'],
            'is_public' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            ...$this->contentImageRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama fasilitas wajib diisi.',
            'name.max' => 'Nama fasilitas maksimal 255 karakter.',
            'slug.regex' => 'Format slug tidak valid. Gunakan huruf kecil dan tanda hubung.',
            'slug.unique' => 'Slug sudah digunakan oleh fasilitas lain.',
            'slug.not_in' => 'Slug tidak boleh menggunakan kata cadangan sistem.',
            'type.required' => 'Jenis fasilitas wajib dipilih.',
            'type.in' => 'Jenis fasilitas tidak valid.',
            'summary.max' => 'Ringkasan maksimal 500 karakter.',
            'description.max' => 'Deskripsi maksimal 5000 karakter.',
            'location.max' => 'Lokasi maksimal 255 karakter.',
            'quantity.integer' => 'Jumlah harus berupa angka.',
            'quantity.min' => 'Jumlah minimal 0.',
            'quantity.max' => 'Jumlah maksimal 9999.',
            'condition.required' => 'Kondisi fasilitas wajib dipilih.',
            'condition.in' => 'Kondisi fasilitas tidak valid.',
            'is_active.boolean' => 'Nilai status aktif tidak valid.',
            'is_public.boolean' => 'Nilai status tampil tidak valid.',
            'sort_order.integer' => 'Urutan harus berupa angka.',
            'sort_order.min' => 'Urutan minimal 0.',
            'sort_order.max' => 'Urutan maksimal 9999.',
            ...$this->contentImageMessages('foto fasilitas'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'is_public' => $this->boolean('is_public'),
            'sort_order' => (int) $this->input('sort_order', 0),
        ]);
        $this->normalizeContentImageInput();
    }
}
