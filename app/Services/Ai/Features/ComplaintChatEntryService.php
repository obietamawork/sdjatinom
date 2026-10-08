<?php

namespace App\Services\Ai\Features;

use App\Data\Ai\ComplaintChatEntryResult;
use App\Data\Ai\FoundationChatbotResponse;
use App\Data\Ai\FoundationSuggestedAction;
use App\Enums\ComplaintCategory;
use App\Enums\ComplaintChatEntryAction;
use App\Enums\ComplaintChatEntryState;
use App\Enums\ComplaintSubmissionType;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ComplaintChatEntryService
{
    /** @var array<int, string> */
    private const FIELDS = ['submission_type', 'is_anonymous', 'name', 'contact', 'category', 'title', 'chronology'];

    public function welcome(): ComplaintChatEntryResult
    {
        return new ComplaintChatEntryResult(new FoundationChatbotResponse(
            answer: 'Saya dapat membantu menyiapkan laporan pengaduan secara bertahap. Jawaban disimpan sementara di sesi server dan tidak dikirim ke AI. Jangan unggah lampiran atau sertakan data pribadi yang tidak diperlukan. Tiket hanya dibuat setelah Anda meninjau dan mengonfirmasi.',
            state: ComplaintChatEntryState::Welcome->value,
            suggestedActions: $this->actions([ComplaintChatEntryAction::Start, ComplaintChatEntryAction::OpenForm]),
        ));
    }

    /** @param array<string, mixed> $data */
    public function respond(
        ComplaintChatEntryState $state,
        array $data,
        ?ComplaintChatEntryAction $action,
        ?string $message,
    ): ComplaintChatEntryResult {
        if ($action === ComplaintChatEntryAction::Restart) {
            return $this->welcome();
        }

        if ($action === ComplaintChatEntryAction::Cancel) {
            return new ComplaintChatEntryResult(new FoundationChatbotResponse(
                answer: 'Pengisian dibatalkan. Tidak ada laporan atau tiket yang dibuat.',
                state: ComplaintChatEntryState::Cancelled->value,
                suggestedActions: $this->actions([ComplaintChatEntryAction::Restart]),
            ), clear: true);
        }

        if ($action === ComplaintChatEntryAction::OpenForm) {
            return $this->handoff();
        }

        if ($action === ComplaintChatEntryAction::Start) {
            return $this->askField([], 'submission_type');
        }

        if ($state === ComplaintChatEntryState::Review && $action === ComplaintChatEntryAction::Confirm) {
            $this->ensureComplete($data);

            return new ComplaintChatEntryResult(new FoundationChatbotResponse(
                answer: 'Laporan sudah dikonfirmasi. Tiket akan dibuat sekarang dan Anda dapat melihat kode pelacakan pada halaman hasil.',
                state: ComplaintChatEntryState::Handoff->value,
                suggestedActions: [],
                redirectUrl: route('complaints.success'),
                redirectLabel: 'Lihat Hasil Pengaduan',
            ), data: $this->clean($data), confirmed: true);
        }

        if ($state !== ComplaintChatEntryState::Collecting) {
            throw ValidationException::withMessages(['message' => 'Mulai pengisian terlebih dahulu.']);
        }

        $field = $data['_next_field'] ?? null;
        if (! is_string($field) || ! in_array($field, self::FIELDS, true)) {
            throw ValidationException::withMessages(['message' => 'Tahap pengisian tidak valid. Silakan mulai lagi.']);
        }

        if ($field === 'is_anonymous' && $action !== null) {
            $value = match ($action) {
                ComplaintChatEntryAction::Anonymous => true,
                ComplaintChatEntryAction::Identified => false,
                default => throw ValidationException::withMessages(['action' => 'Pilih anonim atau cantumkan identitas.']),
            };
        } else {
            if ($action === ComplaintChatEntryAction::Skip && ! $this->optional($field, $data)) {
                throw ValidationException::withMessages(['action' => 'Tahap ini wajib diisi.']);
            }
            $value = $action === ComplaintChatEntryAction::Skip ? null : $this->validateField($field, trim((string) $message), $data);
        }

        $data[$field] = $value;

        return $this->advance($data, $field);
    }

    /** @param array<string, mixed> $data */
    private function advance(array $data, string $currentField): ComplaintChatEntryResult
    {
        $index = array_search($currentField, self::FIELDS, true);
        $next = is_int($index) ? self::FIELDS[$index + 1] ?? null : null;

        while ($next !== null && $this->autoSkip($next, $data)) {
            $data[$next] = null;
            $next = self::FIELDS[(array_search($next, self::FIELDS, true) ?: 0) + 1] ?? null;
        }

        if ($next !== null) {
            return $this->askField($data, $next);
        }

        $this->ensureComplete($data);

        return new ComplaintChatEntryResult(new FoundationChatbotResponse(
            answer: $this->summary($data),
            state: ComplaintChatEntryState::Review->value,
            suggestedActions: $this->actions([ComplaintChatEntryAction::Confirm, ComplaintChatEntryAction::Restart, ComplaintChatEntryAction::Cancel]),
        ), data: $this->clean($data));
    }

    /** @param array<string, mixed> $data */
    private function askField(array $data, string $field): ComplaintChatEntryResult
    {
        $data['_next_field'] = $field;
        $actions = match ($field) {
            'is_anonymous' => [ComplaintChatEntryAction::Anonymous, ComplaintChatEntryAction::Identified, ComplaintChatEntryAction::Cancel],
            default => $this->optional($field, $data)
                ? [ComplaintChatEntryAction::Skip, ComplaintChatEntryAction::Cancel]
                : [ComplaintChatEntryAction::Cancel],
        };

        return new ComplaintChatEntryResult(new FoundationChatbotResponse(
            answer: $this->prompt($field, $data),
            state: ComplaintChatEntryState::Collecting->value,
            suggestedActions: $this->actions($actions),
        ), data: $data, nextField: $field);
    }

    /** @param array<string, mixed> $data */
    private function validateField(string $field, string $value, array $data): mixed
    {
        $rules = match ($field) {
            'submission_type' => ['required', Rule::in(array_map(fn (ComplaintSubmissionType $type) => $type->value, ComplaintSubmissionType::cases()))],
            'is_anonymous' => ['required', 'boolean'],
            'name' => ['required', 'string', 'max:150'],
            'contact' => ['nullable', 'email:rfc', 'max:150'],
            'category' => ['required', Rule::in(array_map(fn (ComplaintCategory $category) => $category->value, ComplaintCategory::cases()))],
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'chronology' => ['required', 'string', 'min:20', 'max:5000'],
            default => throw ValidationException::withMessages(['message' => 'Kolom pengisian tidak dikenal.']),
        };

        if ($field === 'submission_type') {
            $value = $this->enumValue($value, ComplaintSubmissionType::cases());
        }
        if ($field === 'category') {
            $value = $this->enumValue($value, ComplaintCategory::cases());
        }

        return Validator::make([$field => $value], [$field => $rules], [
            '*.required' => 'Nilai ini wajib diisi.',
            '*.in' => 'Pilih salah satu pilihan yang tersedia.',
            '*.min' => 'Nilai terlalu singkat.',
            '*.email' => 'Alamat email tidak valid.',
        ])->validate()[$field];
    }

    /** @param array<int, object> $cases */
    private function enumValue(string $value, array $cases): string
    {
        $normalized = Str::lower($value);
        foreach ($cases as $case) {
            if ($normalized === Str::lower($case->value) || $normalized === Str::lower($case->label())) {
                return $case->value;
            }
        }

        return $value;
    }

    /** @param array<string, mixed> $data */
    private function ensureComplete(array $data): void
    {
        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $data) || ($data[$field] === null && ! $this->optional($field, $data))) {
                throw ValidationException::withMessages(['message' => 'Data belum lengkap. Silakan mulai lagi.']);
            }
        }
    }

    /** @param array<string, mixed> $data */
    private function optional(string $field, array $data): bool
    {
        return in_array($field, ['contact'], true) || ($field === 'name' && (bool) ($data['is_anonymous'] ?? false));
    }

    /** @param array<string, mixed> $data */
    private function autoSkip(string $field, array $data): bool
    {
        return $field === 'name' && (bool) ($data['is_anonymous'] ?? false)
            || $field === 'contact' && (bool) ($data['is_anonymous'] ?? false);
    }

    /** @param array<string, mixed> $data */
    private function clean(array $data): array
    {
        unset($data['_next_field']);

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function summary(array $data): string
    {
        $type = ComplaintSubmissionType::tryFrom((string) $data['submission_type'])?->label() ?? 'Masukan';
        $category = ComplaintCategory::tryFrom((string) $data['category'])?->label() ?? 'Lainnya';
        $identity = (bool) $data['is_anonymous'] ? 'anonim' : 'beridentitas';

        return "Data laporan sudah lengkap: {$type}, kategori {$category}, identitas {$identity}, judul “{$data['title']}”, kronologi {$this->length($data['chronology'])} karakter. Tekan konfirmasi untuk membuat tiket. Jika ada yang salah, pilih mulai lagi.";
    }

    private function length(string $value): int
    {
        return mb_strlen($value);
    }

    /** @param array<string, mixed> $data */
    private function handoff(): ComplaintChatEntryResult
    {
        return new ComplaintChatEntryResult(new FoundationChatbotResponse(
            answer: 'Gunakan formulir resmi untuk mengunggah lampiran dan mengirim laporan. Chat tidak mengirim laporan secara otomatis.',
            state: ComplaintChatEntryState::Handoff->value,
            suggestedActions: $this->actions([ComplaintChatEntryAction::Restart]),
            redirectUrl: route('complaints.create'),
            redirectLabel: 'Buka Form Pengaduan',
        ));
    }

    private function prompt(string $field, array $data): string
    {
        return match ($field) {
            'submission_type' => 'Ketik jenis masukan: Kritik, Saran, atau Pengaduan.',
            'is_anonymous' => 'Pilih apakah laporan dikirim secara anonim atau mencantumkan identitas.',
            'name' => 'Ketik nama pelapor.',
            'contact' => 'Ketik email tindak lanjut jika ingin menerima pembaruan, atau pilih Lewati.',
            'category' => 'Ketik kategori: Pembelajaran, Sarana dan Prasarana, Pelayanan Sekolah, Keamanan dan Kenyamanan, atau Lainnya.',
            'title' => 'Ketik judul laporan (minimal 5 karakter).',
            'chronology' => 'Ketik kronologi faktual minimal 20 karakter. Jangan sertakan data pribadi yang tidak diperlukan.',
            default => 'Ketik nilai yang diminta.',
        };
    }

    /** @param array<int, ComplaintChatEntryAction> $actions */
    private function actions(array $actions): array
    {
        return array_map(fn (ComplaintChatEntryAction $action) => new FoundationSuggestedAction($action->value, $action->label()), $actions);
    }
}
