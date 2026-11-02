<?php

namespace App\Http\Requests\Public;

use App\Enums\PpdbDocumentType;
use App\Http\Requests\Public\Concerns\RejectsHoneypot;
use App\Models\PpdbDocument;
use App\Models\PpdbPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StorePpdbApplicationRequest extends FormRequest
{
    use RejectsHoneypot;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $periodId = PpdbPeriod::query()->open()->value('id') ?? 0;
        $draftId = $this->session()->get('ppdb.draft_id');
        $existingTypes = $draftId
            ? PpdbDocument::query()
                ->where('ppdb_applicant_id', $draftId)
                ->get(['type'])
                ->map(fn (PpdbDocument $document) => $document->type->value)
                ->all()
            : [];
        $maxSize = (int) config('ppdb.documents.max_size_kb', 8192);
        $extensions = config('ppdb.documents.allowed_extensions', ['pdf', 'jpg', 'jpeg', 'png', 'webp']);

        return [
            'full_name' => ['required', 'string', 'max:150'],
            'nisn' => [
                'nullable', 'digits:10',
                Rule::unique('ppdb_applicants', 'nisn')
                    ->where('ppdb_period_id', $periodId)
                    ->ignore($draftId),
            ],
            'nik' => [
                'required', 'digits:16',
                Rule::unique('ppdb_applicants', 'nik')
                    ->where('ppdb_period_id', $periodId)
                    ->ignore($draftId),
            ],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'address' => ['required', 'string', 'max:2000'],
            'previous_school' => ['nullable', 'string', 'max:150'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_relationship' => ['required', Rule::in(['Ayah', 'Ibu', 'Wali'])],
            'guardian_phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s\-]{8,19}$/'],
            'guardian_email' => ['nullable', 'email:rfc', 'max:255'],
            'family_card' => [
                Rule::requiredIf(! in_array(PpdbDocumentType::FamilyCard->value, $existingTypes, true)),
                'file', File::types($extensions)->max($maxSize),
            ],
            'birth_certificate' => [
                Rule::requiredIf(! in_array(PpdbDocumentType::BirthCertificate->value, $existingTypes, true)),
                'file', File::types($extensions)->max($maxSize),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'full_name.max' => 'Nama lengkap maksimal 150 karakter.',
            'nisn.digits' => 'NISN harus terdiri dari 10 digit.',
            'nisn.unique' => 'NISN sudah terdaftar pada periode ini.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit.',
            'nik.unique' => 'NIK sudah terdaftar pada periode ini.',
            'gender.in' => 'Jenis kelamin tidak valid.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh melewati hari ini.',
            'guardian_relationship.in' => 'Hubungan dengan calon siswa tidak valid.',
            'guardian_phone.regex' => 'Nomor telepon wali tidak valid.',
            'guardian_email.email' => 'Alamat email wali tidak valid.',
            '*.file' => 'Dokumen harus berupa berkas yang valid.',
            '*.mimes' => 'Dokumen harus berformat PDF, JPG, JPEG, PNG, atau WebP.',
            '*.max' => 'Ukuran setiap dokumen maksimal '.round(config('ppdb.documents.max_size_kb', 8192) / 1024).' MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name' => 'nama lengkap calon siswa',
            'nisn' => 'NISN',
            'nik' => 'NIK',
            'gender' => 'jenis kelamin',
            'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir',
            'address' => 'alamat',
            'guardian_name' => 'nama orang tua/wali',
            'guardian_relationship' => 'hubungan orang tua/wali',
            'guardian_phone' => 'nomor telepon orang tua/wali',
            'family_card' => 'Kartu Keluarga',
            'birth_certificate' => 'Akta Kelahiran',
        ];
    }
}
