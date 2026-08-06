<?php

namespace App\Http\Requests\Admin;

use App\Enums\StaffMemberType;
use App\Http\Requests\Admin\Concerns\ValidatesContentImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffMemberRequest extends FormRequest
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
        $staffMemberId = $this->route('staff_member')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('staff_members', 'slug')->ignore($staffMemberId),
                Rule::notIn($this->forbiddenSlugs),
            ],
            'type' => ['required', Rule::in(StaffMemberType::Teacher->value, StaffMemberType::Staff->value)],
            'position' => ['required', 'string', 'max:255'],
            'subject_or_duty' => ['nullable', 'string', 'max:255'],
            'education' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
            'is_public' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            ...$this->contentImageRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',
            'slug.regex' => 'Format slug tidak valid. Gunakan huruf kecil dan tanda hubung.',
            'slug.unique' => 'Slug sudah digunakan oleh profil lain.',
            'slug.not_in' => 'Slug tidak boleh menggunakan kata cadangan sistem.',
            'type.required' => 'Jenis personel wajib dipilih.',
            'type.in' => 'Jenis personel tidak valid.',
            'position.required' => 'Jabatan wajib diisi.',
            'position.max' => 'Jabatan maksimal 255 karakter.',
            'subject_or_duty.max' => 'Mata pelajaran atau bidang tugas maksimal 255 karakter.',
            'education.max' => 'Pendidikan maksimal 255 karakter.',
            'bio.max' => 'Bio maksimal 5000 karakter.',
            'is_active.boolean' => 'Nilai status aktif tidak valid.',
            'is_public.boolean' => 'Nilai status tampil tidak valid.',
            'sort_order.integer' => 'Urutan harus berupa angka.',
            'sort_order.min' => 'Urutan minimal 0.',
            'sort_order.max' => 'Urutan maksimal 9999.',
            ...$this->contentImageMessages('foto profil'),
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
