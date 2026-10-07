<?php

namespace App\Services\Ai\Features;

use App\Data\Ai\FoundationChatbotResponse;
use App\Data\Ai\FoundationSuggestedAction;
use App\Data\Ai\PpdbChatEntryResult;
use App\Enums\PpdbChatEntryAction;
use App\Enums\PpdbChatEntryState;
use App\Enums\PpdbDocumentType;
use App\Models\PpdbApplicant;
use App\Models\PpdbPeriod;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PpdbChatEntryService
{
    /** @var array<int, string> */
    private const FIELDS = [
        'full_name', 'nisn', 'nik', 'gender', 'birth_place', 'birth_date', 'address',
        'previous_school', 'guardian_name', 'guardian_relationship', 'guardian_phone',
        'guardian_email',
    ];

    public function welcome(): PpdbChatEntryResult
    {
        return new PpdbChatEntryResult(new FoundationChatbotResponse(
            answer: 'Saya dapat membantu menyelesaikan pendaftaran PPDB secara bertahap. Data divalidasi oleh server, dokumen disimpan privat, dan pendaftaran hanya dikirim setelah Anda meninjau serta memberikan persetujuan.',
            state: PpdbChatEntryState::Welcome->value,
            suggestedActions: $this->actions([
                PpdbChatEntryAction::Start,
                PpdbChatEntryAction::OpenForm,
            ]),
        ));
    }

    /** @param array<string, mixed> $data */
    public function respond(
        PpdbChatEntryState $state,
        array $data,
        ?PpdbChatEntryAction $action,
        ?string $message,
    ): PpdbChatEntryResult {
        if ($action === PpdbChatEntryAction::Restart) {
            return $this->welcome();
        }

        if ($action === PpdbChatEntryAction::Cancel) {
            return new PpdbChatEntryResult(new FoundationChatbotResponse(
                answer: in_array($state, [PpdbChatEntryState::Documents, PpdbChatEntryState::Consent], true)
                    ? 'Pengisian dihentikan. Draft privat yang sudah dibuat tidak dikirim dan dapat dilanjutkan melalui formulir PPDB pada sesi browser ini.'
                    : 'Pengisian dibatalkan. Tidak ada draft PPDB yang dibuat atau dikirim.',
                state: PpdbChatEntryState::Cancelled->value,
                suggestedActions: $this->actions([PpdbChatEntryAction::Restart]),
            ), clear: true);
        }

        if ($action === PpdbChatEntryAction::OpenForm) {
            return $this->handoff($data);
        }

        if ($action === PpdbChatEntryAction::Start) {
            $this->ensureOpenPeriod();

            return $this->askField([], self::FIELDS[0]);
        }

        if ($action === PpdbChatEntryAction::Skip) {
            $field = $data['_next_field'] ?? null;
            if (! is_string($field) || ! $this->optional($field)) {
                throw ValidationException::withMessages(['action' => 'Tahap ini tidak dapat dilewati.']);
            }

            $data[$field] = null;

            return $this->advance($data, $field);
        }

        if ($state === PpdbChatEntryState::Review && $action === PpdbChatEntryAction::Confirm) {
            $this->ensureComplete($data);

            return new PpdbChatEntryResult(new FoundationChatbotResponse(
                answer: 'Data sudah dikonfirmasi. Draft privat sedang dibuat agar dokumen dapat diunggah melalui chat.',
                state: PpdbChatEntryState::Documents->value,
                suggestedActions: [],
            ), data: $this->clean($data), nextField: null, confirmed: true);
        }

        if ($state === PpdbChatEntryState::Consent && $action === PpdbChatEntryAction::Submit) {
            return new PpdbChatEntryResult(new FoundationChatbotResponse(
                answer: 'Persetujuan diterima. Pendaftaran sedang dikirim melalui workflow resmi PPDB.',
                state: PpdbChatEntryState::Submitted->value,
                suggestedActions: [],
            ), submitted: true);
        }

        if ($state !== PpdbChatEntryState::Collecting) {
            throw ValidationException::withMessages(['message' => 'Mulai pengisian terlebih dahulu.']);
        }

        $field = $data['_next_field'] ?? null;
        if (! is_string($field) || ! in_array($field, self::FIELDS, true)) {
            throw ValidationException::withMessages(['message' => 'Tahap pengisian tidak valid. Silakan mulai lagi.']);
        }

        $value = $this->validateField($field, trim((string) $message));
        $data[$field] = $value;

        return $this->advance($data, $field);
    }

    public function afterDraftCreated(PpdbApplicant $applicant): PpdbChatEntryResult
    {
        return $this->documentStep($applicant);
    }

    public function afterDocumentUploaded(PpdbApplicant $applicant): PpdbChatEntryResult
    {
        return $this->documentStep($applicant);
    }

    private function documentStep(PpdbApplicant $applicant): PpdbChatEntryResult
    {
        $next = $this->nextDocument($applicant);

        if ($next instanceof PpdbDocumentType) {
            return new PpdbChatEntryResult(new FoundationChatbotResponse(
                answer: "Unggah {$next->label()} dalam format PDF, JPG, JPEG, PNG, atau WebP. Ukuran maksimal ".round(config('ppdb.documents.max_size_kb', 8192) / 1024).' MB. Dokumen disimpan privat dan tidak dikirim ke AI.',
                state: PpdbChatEntryState::Documents->value,
                suggestedActions: $this->actions([PpdbChatEntryAction::Cancel]),
                inputType: 'file',
                inputName: $next->value,
                inputAccept: '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
            ));
        }

        return new PpdbChatEntryResult(new FoundationChatbotResponse(
            answer: 'Data dan dokumen sudah lengkap. Data digunakan untuk proses PPDB, verifikasi administrasi, serta komunikasi resmi sekolah. Dokumen tidak dikirim kepada layanan AI. Dengan memilih “Saya Setuju dan Kirim Pendaftaran”, Anda menyatakan data yang diberikan benar dan menyetujui pemrosesan data untuk keperluan PPDB.',
            state: PpdbChatEntryState::Consent->value,
            suggestedActions: $this->actions([
                PpdbChatEntryAction::Submit,
                PpdbChatEntryAction::Cancel,
            ]),
        ));
    }

    public function nextDocument(PpdbApplicant $applicant): ?PpdbDocumentType
    {
        $applicant->loadMissing('documents');
        $uploaded = $applicant->documents->pluck('type')->map->value->all();

        return collect(PpdbDocumentType::cases())
            ->first(fn (PpdbDocumentType $type) => ! in_array($type->value, $uploaded, true));
    }

    /** @param array<string, mixed> $data */
    private function advance(array $data, string $currentField): PpdbChatEntryResult
    {
        $index = array_search($currentField, self::FIELDS, true);
        $next = is_int($index) ? self::FIELDS[$index + 1] ?? null : null;
        if ($next !== null) {
            return $this->askField($data, $next);
        }

        $this->ensureComplete($data);

        return new PpdbChatEntryResult(new FoundationChatbotResponse(
            answer: $this->summary($data),
            state: PpdbChatEntryState::Review->value,
            suggestedActions: $this->actions([
                PpdbChatEntryAction::Confirm,
                PpdbChatEntryAction::Restart,
                PpdbChatEntryAction::Cancel,
            ]),
        ), data: $this->clean($data));
    }

    /** @param array<string, mixed> $data */
    private function askField(array $data, string $field): PpdbChatEntryResult
    {
        $data['_next_field'] = $field;
        $optional = $this->optional($field);
        $actions = $optional
            ? [PpdbChatEntryAction::Skip, PpdbChatEntryAction::Cancel]
            : [PpdbChatEntryAction::Cancel];

        return new PpdbChatEntryResult(new FoundationChatbotResponse(
            answer: $this->prompt($field, $optional),
            state: PpdbChatEntryState::Collecting->value,
            suggestedActions: $this->actions($actions),
        ), data: $data, nextField: $field);
    }

    private function validateField(string $field, string $value): mixed
    {
        if ($this->optional($field) && $this->isSkip($value)) {
            return null;
        }

        $period = $this->ensureOpenPeriod();
        $rules = match ($field) {
            'full_name' => ['required', 'string', 'max:150'],
            'nisn' => ['nullable', 'digits:10', Rule::unique('ppdb_applicants', 'nisn')->where('ppdb_period_id', $period->getKey())],
            'nik' => ['required', 'digits:16', Rule::unique('ppdb_applicants', 'nik')->where('ppdb_period_id', $period->getKey())],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'address' => ['required', 'string', 'max:2000'],
            'previous_school' => ['nullable', 'string', 'max:150'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_relationship' => ['required', Rule::in(['Ayah', 'Ibu', 'Wali'])],
            'guardian_phone' => ['required', 'string', 'max:30', 'regex:/^\\+?[0-9][0-9\\s\\-]{8,19}$/'],
            'guardian_email' => ['nullable', 'email:rfc', 'max:255'],
            default => throw ValidationException::withMessages(['message' => 'Kolom pengisian tidak dikenal.']),
        };

        if ($field === 'gender') {
            $normalized = Str::lower($value);
            $value = match (true) {
                in_array($normalized, ['l', 'lk', 'laki', 'laki-laki', 'laki laki'], true) => 'L',
                in_array($normalized, ['p', 'pr', 'perempuan'], true) => 'P',
                default => $value,
            };
        }

        $validated = Validator::make([$field => $value], [$field => $rules], [
            '*.required' => 'Nilai ini wajib diisi.',
            '*.digits' => 'Masukkan angka dengan jumlah digit yang benar.',
            '*.in' => 'Pilih salah satu pilihan yang tersedia.',
            '*.before_or_equal' => 'Tanggal lahir tidak boleh melewati hari ini.',
            '*.regex' => 'Nomor telepon wali tidak valid.',
            '*.email' => 'Alamat email wali tidak valid.',
        ])->validate();

        return $validated[$field];
    }

    /** @param array<string, mixed> $data */
    private function ensureComplete(array $data): void
    {
        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $data) || ($data[$field] === null && ! $this->optional($field))) {
                throw ValidationException::withMessages(['message' => 'Data belum lengkap. Silakan mulai lagi.']);
            }
        }
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function clean(array $data): array
    {
        unset($data['_next_field']);

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function handoff(array $data): PpdbChatEntryResult
    {
        $this->ensureOpenPeriod();

        return new PpdbChatEntryResult(new FoundationChatbotResponse(
            answer: 'Gunakan formulir standar untuk melanjutkan. Chat tidak mengirim data atau dokumen secara otomatis.',
            state: PpdbChatEntryState::Handoff->value,
            suggestedActions: $this->actions([PpdbChatEntryAction::Restart]),
            redirectUrl: route('ppdb.create'),
            redirectLabel: 'Buka Formulir PPDB',
        ), data: $this->clean($data), nextField: null);
    }

    /** @param array<string, mixed> $data */
    private function summary(array $data): string
    {
        $mask = fn (?string $value, int $visible = 4): string => $value === null || $value === ''
            ? 'tidak diisi'
            : str_repeat('•', max(0, mb_strlen($value) - $visible)).mb_substr($value, -$visible);

        $email = (string) ($data['guardian_email'] ?? '');
        $maskedEmail = $email === '' ? 'tidak diisi' : preg_replace('/^(.).+(@.+)$/', '$1•••$2', $email);

        return "Data awal sudah lengkap. NIK: {$mask((string) $data['nik'])}; telepon wali: {$mask((string) $data['guardian_phone'])}; email: {$maskedEmail}. Tekan konfirmasi untuk membuat draft privat dan melanjutkan ke formulir dokumen. Jika ada yang salah, pilih mulai lagi.";
    }

    private function prompt(string $field, bool $optional): string
    {
        $prompt = match ($field) {
            'full_name' => 'Ketik nama lengkap calon siswa sesuai dokumen.',
            'nisn' => 'Ketik NISN 10 digit jika sudah memiliki.',
            'nik' => 'Ketik NIK 16 digit calon siswa.',
            'gender' => 'Ketik jenis kelamin: Laki-laki atau Perempuan.',
            'birth_place' => 'Ketik tempat lahir calon siswa.',
            'birth_date' => 'Ketik tanggal lahir dengan format YYYY-MM-DD.',
            'address' => 'Ketik alamat lengkap calon siswa.',
            'previous_school' => 'Ketik asal TK/RA jika ada.',
            'guardian_name' => 'Ketik nama orang tua atau wali.',
            'guardian_relationship' => 'Ketik hubungan: Ayah, Ibu, atau Wali.',
            'guardian_phone' => 'Ketik nomor telepon orang tua atau wali.',
            'guardian_email' => 'Ketik email orang tua atau wali jika ingin menerima pemberitahuan.',
            default => 'Ketik nilai yang diminta.',
        };

        return $optional ? $prompt.' Pilih Lewati jika tidak ingin mengisinya.' : $prompt;
    }

    private function optional(string $field): bool
    {
        return in_array($field, ['nisn', 'previous_school', 'guardian_email'], true);
    }

    private function isSkip(string $value): bool
    {
        return in_array(Str::lower($value), ['-', 'skip', 'lewati', 'tidak ada', 'tidak diisi'], true);
    }

    private function ensureOpenPeriod(): PpdbPeriod
    {
        $period = PpdbPeriod::query()->open()->latest('starts_at')->first();
        if ($period === null) {
            throw ValidationException::withMessages(['message' => 'Pendaftaran PPDB belum dibuka.']);
        }

        return $period;
    }

    /** @param array<int, PpdbChatEntryAction> $actions
     * @return array<int, FoundationSuggestedAction>
     */
    private function actions(array $actions): array
    {
        return array_map(
            fn (PpdbChatEntryAction $action) => new FoundationSuggestedAction($action->value, $action->label()),
            $actions,
        );
    }
}
