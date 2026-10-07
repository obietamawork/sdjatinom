<?php

namespace App\Services\Ai\Features;

use App\Data\Ai\AiRequest;
use App\Data\Ai\FoundationChatbotResponse;
use App\Data\Ai\FoundationSuggestedAction;
use App\Enums\AiFeature;
use App\Enums\PpdbChatAction;
use App\Enums\PpdbChatState;
use App\Models\PpdbPeriod;
use App\Services\Ai\AiManager;
use App\Services\Ai\AiSensitiveDataRedactor;
use App\Services\Ai\Prompts\PpdbChatbotFoundationPrompt;
use App\Services\Ai\StateMachines\PpdbChatStateMachine;
use Illuminate\Support\Str;

class PpdbChatbotFoundationService
{
    public function __construct(
        private readonly AiManager $ai,
        private readonly AiSensitiveDataRedactor $redactor,
        private readonly PpdbChatStateMachine $stateMachine,
        private readonly PpdbChatbotFoundationPrompt $prompt,
    ) {}

    public function welcome(): FoundationChatbotResponse
    {
        return new FoundationChatbotResponse(
            answer: 'Saya dapat membantu menjelaskan persyaratan, jadwal, alur pendaftaran, dan dokumen PPDB. Pengisian data tetap dilakukan melalui formulir resmi.',
            state: PpdbChatState::Welcome->value,
            suggestedActions: $this->actions([
                PpdbChatAction::ViewRequirements,
                PpdbChatAction::ViewSchedule,
                PpdbChatAction::ExplainProcess,
                PpdbChatAction::OpenForm,
            ]),
        );
    }

    public function disabled(): FoundationChatbotResponse
    {
        return new FoundationChatbotResponse(
            answer: 'Asisten PPDB sedang tidak diaktifkan. Informasi dan formulir PPDB tetap dapat digunakan langsung.',
            state: PpdbChatState::Welcome->value,
            suggestedActions: [],
            fallbackUsed: true,
            fallbackReason: 'feature_disabled',
            redirectUrl: route('ppdb.index'),
            redirectLabel: 'Buka Halaman PPDB',
        );
    }

    public function respond(
        PpdbChatState $state,
        ?PpdbChatAction $action,
        ?string $message,
        string $sessionHash,
    ): FoundationChatbotResponse {
        if (! (bool) config('ai.features.ppdb_chatbot_foundation', false)) {
            return $this->disabled();
        }

        if ($action !== null) {
            return $this->respondToAction($state, $action);
        }

        return $this->respondToMessage($state, trim((string) $message), $sessionHash);
    }

    private function respondToAction(PpdbChatState $state, PpdbChatAction $action): FoundationChatbotResponse
    {
        $nextState = $this->stateMachine->transition($state, $action);

        return match ($action) {
            PpdbChatAction::ViewRequirements => $this->requirements($nextState),
            PpdbChatAction::ViewSchedule => $this->schedule($nextState),
            PpdbChatAction::ExplainProcess => $this->process($nextState),
            PpdbChatAction::CheckDocuments => $this->documents($nextState),
            PpdbChatAction::OpenForm => new FoundationChatbotResponse(
                answer: 'Formulir PPDB resmi siap dibuka. Data dan dokumen hanya dikirim setelah Anda meninjau serta memberikan persetujuan pada alur standar.',
                state: $nextState->value,
                suggestedActions: $this->actions([PpdbChatAction::Finish, PpdbChatAction::Restart]),
                redirectUrl: route('ppdb.create'),
                redirectLabel: 'Buka Formulir PPDB',
            ),
            PpdbChatAction::ContactSchool => new FoundationChatbotResponse(
                answer: 'Gunakan halaman kontak resmi bila informasi PPDB yang Anda perlukan belum tersedia.',
                state: $nextState->value,
                suggestedActions: $this->mainActions(),
                redirectUrl: route('contact.index'),
                redirectLabel: 'Buka Halaman Kontak',
            ),
            PpdbChatAction::Finish => new FoundationChatbotResponse(
                answer: 'Percakapan PPDB selesai. Semoga proses pendaftaran berjalan lancar.',
                state: $nextState->value,
                suggestedActions: $this->actions([PpdbChatAction::Restart]),
            ),
            PpdbChatAction::Cancel => new FoundationChatbotResponse(
                answer: 'Percakapan dibatalkan. Tidak ada data pendaftaran yang dibuat atau dikirim melalui chat ini.',
                state: $nextState->value,
                suggestedActions: $this->actions([PpdbChatAction::Restart]),
            ),
            PpdbChatAction::Restart => $this->welcome(),
        };
    }

    private function respondToMessage(PpdbChatState $state, string $message, string $sessionHash): FoundationChatbotResponse
    {
        if (in_array($state, [PpdbChatState::Completed, PpdbChatState::Cancelled], true)) {
            return new FoundationChatbotResponse(
                answer: 'Percakapan ini sudah berakhir. Pilih Mulai Lagi untuk membuka sesi informasi baru.',
                state: $state->value,
                suggestedActions: $this->actions([PpdbChatAction::Restart]),
            );
        }

        if ($state === PpdbChatState::RedirectToForm) {
            return new FoundationChatbotResponse(
                answer: 'Silakan buka formulir resmi atau mulai lagi bila ingin melihat informasi lain.',
                state: $state->value,
                suggestedActions: $this->actions([PpdbChatAction::Finish, PpdbChatAction::Restart]),
                redirectUrl: route('ppdb.create'),
                redirectLabel: 'Buka Formulir PPDB',
            );
        }

        $keywordAction = $this->keywordAction($message);
        if ($keywordAction !== null) {
            return $this->respondToAction($state, $keywordAction);
        }

        if (! (bool) config('ai.enabled', false)) {
            return $this->fallback('ai_disabled');
        }

        $response = $this->ai->generate(new AiRequest(
            feature: AiFeature::PpdbChatbotFoundation->value,
            userContent: Str::limit($this->redactor->redact($message), 500, ''),
            systemInstruction: $this->prompt->systemInstruction(),
            context: $this->context(),
            schema: $this->schema(),
            model: config('ai.models.ppdb_chatbot_foundation') ?: null,
            maxTokens: 500,
            metadata: ['session_hash' => $sessionHash],
        ));

        if (! $response->success) {
            return $this->fallback($response->fallbackReason ?? $response->errorCategory ?? 'provider_failure');
        }

        $answer = trim((string) ($response->structuredData['answer'] ?? ''));
        if ($answer === '') {
            return $this->fallback('empty_response');
        }

        $suggestedActions = $this->validatedAiActions($response->structuredData['suggested_actions'] ?? []);
        if ($suggestedActions === null) {
            return $this->fallback('invalid_feature_action');
        }

        return new FoundationChatbotResponse(
            answer: $answer,
            state: PpdbChatState::Information->value,
            suggestedActions: $suggestedActions !== [] ? $suggestedActions : $this->mainActions(),
            fallbackUsed: $response->fallbackUsed,
            fallbackReason: $response->fallbackReason,
        );
    }

    private function requirements(PpdbChatState $state): FoundationChatbotResponse
    {
        $period = $this->activePeriod();
        $answer = $period
            ? "Persyaratan {$period->name}: ".preg_replace('/\s+/', ' ', trim($period->requirements))
            : 'Belum ada periode PPDB aktif. Persyaratan akan ditampilkan pada halaman PPDB setelah diumumkan sekolah.';

        return new FoundationChatbotResponse(
            answer: $answer,
            state: $state->value,
            suggestedActions: $this->actions([
                PpdbChatAction::ViewSchedule,
                PpdbChatAction::CheckDocuments,
                PpdbChatAction::OpenForm,
            ]),
        );
    }

    private function schedule(PpdbChatState $state): FoundationChatbotResponse
    {
        $period = $this->activePeriod();
        $answer = $period
            ? sprintf(
                '%s berlangsung dari %s WIB sampai %s WIB. Status saat ini: %s.',
                $period->name,
                $period->starts_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY, HH:mm'),
                $period->ends_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY, HH:mm'),
                $period->timingLabel(),
            )
            : 'Belum ada jadwal PPDB aktif yang diumumkan sekolah.';

        return new FoundationChatbotResponse(
            answer: $answer,
            state: $state->value,
            suggestedActions: $this->actions([
                PpdbChatAction::ViewRequirements,
                PpdbChatAction::ExplainProcess,
                PpdbChatAction::OpenForm,
            ]),
        );
    }

    private function process(PpdbChatState $state): FoundationChatbotResponse
    {
        return new FoundationChatbotResponse(
            answer: 'Alur PPDB: isi formulir dan unggah dokumen, tinjau kembali data, berikan persetujuan, lalu tekan Kirim Pendaftaran. Nomor pendaftaran dibuat setelah pengiriman final.',
            state: $state->value,
            suggestedActions: $this->actions([
                PpdbChatAction::CheckDocuments,
                PpdbChatAction::ViewSchedule,
                PpdbChatAction::OpenForm,
            ]),
        );
    }

    private function documents(PpdbChatState $state): FoundationChatbotResponse
    {
        return new FoundationChatbotResponse(
            answer: 'Siapkan Kartu Keluarga dan Akta Kelahiran. Format yang diterima PDF, JPG, JPEG, PNG, atau WebP dengan ukuran maksimal 8 MB per berkas. Dokumen tidak pernah dikirim ke AI.',
            state: $state->value,
            suggestedActions: $this->actions([
                PpdbChatAction::ViewRequirements,
                PpdbChatAction::OpenForm,
                PpdbChatAction::ContactSchool,
            ]),
        );
    }

    private function fallback(string $reason): FoundationChatbotResponse
    {
        return new FoundationChatbotResponse(
            answer: 'Jawaban AI sedang tidak tersedia. Anda tetap dapat memilih informasi PPDB berikut atau membuka formulir resmi.',
            state: PpdbChatState::Information->value,
            suggestedActions: $this->mainActions(),
            fallbackUsed: true,
            fallbackReason: $reason,
        );
    }

    private function keywordAction(string $message): ?PpdbChatAction
    {
        $message = Str::lower($message);

        return match (true) {
            str_contains($message, 'jadwal'), str_contains($message, 'kapan') => PpdbChatAction::ViewSchedule,
            str_contains($message, 'syarat'), str_contains($message, 'persyaratan') => PpdbChatAction::ViewRequirements,
            str_contains($message, 'dokumen'), str_contains($message, 'berkas') => PpdbChatAction::CheckDocuments,
            str_contains($message, 'cara'), str_contains($message, 'alur'), str_contains($message, 'proses') => PpdbChatAction::ExplainProcess,
            str_contains($message, 'form') => PpdbChatAction::OpenForm,
            str_contains($message, 'kontak'), str_contains($message, 'hubungi') => PpdbChatAction::ContactSchool,
            default => null,
        };
    }

    /** @return array<int, array{title: string, content: string}> */
    private function context(): array
    {
        $period = $this->activePeriod();
        $content = $period
            ? implode("\n", [
                "Periode: {$period->name}",
                "Tahun ajaran: {$period->school_year}",
                "Persyaratan: {$period->requirements}",
                "Mulai: {$period->starts_at->timezone('Asia/Jakarta')->toDateTimeString()} WIB",
                "Selesai: {$period->ends_at->timezone('Asia/Jakarta')->toDateTimeString()} WIB",
                "Status: {$period->timingLabel()}",
            ])
            : 'Belum ada periode PPDB aktif.';

        return [['title' => 'Informasi PPDB resmi', 'content' => $content]];
    }

    /** @return array<string, mixed> */
    private function schema(): array
    {
        return [
            'fields' => ['answer' => 'string', 'suggested_actions' => 'array'],
            'required' => ['answer', 'suggested_actions'],
            'max_lengths' => ['answer' => 1000],
            'max_output_length' => 2200,
            'defaults' => ['suggested_actions' => []],
        ];
    }

    /** @param array<int, mixed> $items
     * @return array<int, FoundationSuggestedAction>|null
     */
    private function validatedAiActions(array $items): ?array
    {
        $actions = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                return null;
            }

            $action = PpdbChatAction::tryFrom((string) ($item['action'] ?? ''));
            if ($action === null || in_array($action, [PpdbChatAction::Finish, PpdbChatAction::Cancel, PpdbChatAction::Restart], true)) {
                return null;
            }
            $actions[] = new FoundationSuggestedAction($action->value, $action->label());
        }

        return array_slice($actions, 0, 4);
    }

    /** @param array<int, PpdbChatAction> $actions
     * @return array<int, FoundationSuggestedAction>
     */
    private function actions(array $actions): array
    {
        return array_map(
            fn (PpdbChatAction $action) => new FoundationSuggestedAction($action->value, $action->label()),
            $actions,
        );
    }

    /** @return array<int, FoundationSuggestedAction> */
    private function mainActions(): array
    {
        return $this->actions([
            PpdbChatAction::ViewRequirements,
            PpdbChatAction::ViewSchedule,
            PpdbChatAction::ExplainProcess,
            PpdbChatAction::OpenForm,
        ]);
    }

    private function activePeriod(): ?PpdbPeriod
    {
        return PpdbPeriod::query()->active()->latest('starts_at')->first();
    }
}
