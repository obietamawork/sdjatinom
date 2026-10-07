<?php

namespace App\Services\Ai\Features;

use App\Data\Ai\AiRequest;
use App\Data\Ai\FoundationChatbotResponse;
use App\Data\Ai\FoundationSuggestedAction;
use App\Enums\AiFeature;
use App\Enums\ComplaintChatAction;
use App\Enums\ComplaintChatState;
use App\Services\Ai\AiManager;
use App\Services\Ai\AiSensitiveDataRedactor;
use App\Services\Ai\Prompts\ComplaintChatbotFoundationPrompt;
use App\Services\Ai\StateMachines\ComplaintChatStateMachine;
use Illuminate\Support\Str;

class ComplaintChatbotFoundationService
{
    public function __construct(
        private readonly AiManager $ai,
        private readonly AiSensitiveDataRedactor $redactor,
        private readonly ComplaintChatStateMachine $stateMachine,
        private readonly ComplaintChatbotFoundationPrompt $prompt,
    ) {}

    public function welcome(): FoundationChatbotResponse
    {
        return new FoundationChatbotResponse(
            answer: 'Saya dapat menjelaskan cara mengirim kritik, saran, atau pengaduan. Isi laporan tetap dikirim melalui formulir resmi, bukan melalui chat.',
            state: ComplaintChatState::Welcome->value,
            suggestedActions: $this->mainActions(),
        );
    }

    public function disabled(): FoundationChatbotResponse
    {
        return new FoundationChatbotResponse(
            answer: 'Asisten pengaduan sedang tidak diaktifkan. Formulir pengaduan standar tetap dapat digunakan langsung.',
            state: ComplaintChatState::Welcome->value,
            suggestedActions: [],
            fallbackUsed: true,
            fallbackReason: 'feature_disabled',
            redirectUrl: route('complaints.index'),
            redirectLabel: 'Buka Halaman Pengaduan',
        );
    }

    public function respond(
        ComplaintChatState $state,
        ?ComplaintChatAction $action,
        ?string $message,
        string $sessionHash,
    ): FoundationChatbotResponse {
        if (! (bool) config('ai.features.complaint_chatbot_foundation', false)) {
            return $this->disabled();
        }

        if ($action !== null) {
            return $this->respondToAction($state, $action);
        }

        return $this->respondToMessage($state, trim((string) $message), $sessionHash);
    }

    private function respondToAction(ComplaintChatState $state, ComplaintChatAction $action): FoundationChatbotResponse
    {
        $nextState = $this->stateMachine->transition($state, $action);

        return match ($action) {
            ComplaintChatAction::ChooseAnonymous => new FoundationChatbotResponse(
                answer: 'Anda dapat memilih Anonim pada formulir. Backend akan menghapus nama dan kontak meskipun nilai tersebut ikut terkirim. Lampiran tetap bersifat opsional dan privat.',
                state: $nextState->value,
                suggestedActions: $this->actions([
                    ComplaintChatAction::ExplainProcess,
                    ComplaintChatAction::OpenForm,
                    ComplaintChatAction::Cancel,
                ]),
            ),
            ComplaintChatAction::IncludeContact => new FoundationChatbotResponse(
                answer: 'Pilih Cantumkan identitas pada formulir. Nama wajib diisi, sedangkan nomor telepon atau email tetap opsional untuk komunikasi tindak lanjut.',
                state: $nextState->value,
                suggestedActions: $this->actions([
                    ComplaintChatAction::ExplainProcess,
                    ComplaintChatAction::OpenForm,
                    ComplaintChatAction::Cancel,
                ]),
            ),
            ComplaintChatAction::ExplainProcess => new FoundationChatbotResponse(
                answer: 'Pilih anonim atau beridentitas, tentukan jenis dan kategori, tulis kronologi faktual, lampirkan bukti bila perlu, setujui pernyataan, lalu kirim. Sistem akan memberikan nomor tiket untuk disimpan.',
                state: $nextState->value,
                suggestedActions: $this->actions([
                    ComplaintChatAction::ChooseAnonymous,
                    ComplaintChatAction::IncludeContact,
                    ComplaintChatAction::OpenForm,
                ]),
            ),
            ComplaintChatAction::OpenForm => new FoundationChatbotResponse(
                answer: 'Formulir resmi siap dibuka. Chat ini tidak mengirim laporan dan tidak menyimpan kronologi sebagai tiket.',
                state: $nextState->value,
                suggestedActions: $this->actions([ComplaintChatAction::Finish, ComplaintChatAction::Restart]),
                redirectUrl: route('complaints.create'),
                redirectLabel: 'Buka Form Pengaduan',
            ),
            ComplaintChatAction::Finish => new FoundationChatbotResponse(
                answer: 'Percakapan selesai. Pastikan laporan resmi dikirim melalui formulir bila Anda ingin mendapatkan nomor tiket.',
                state: $nextState->value,
                suggestedActions: $this->actions([ComplaintChatAction::Restart]),
            ),
            ComplaintChatAction::Cancel => new FoundationChatbotResponse(
                answer: 'Percakapan dibatalkan. Tidak ada laporan atau tiket yang dibuat melalui chat ini.',
                state: $nextState->value,
                suggestedActions: $this->actions([ComplaintChatAction::Restart]),
            ),
            ComplaintChatAction::Restart => $this->welcome(),
        };
    }

    private function respondToMessage(ComplaintChatState $state, string $message, string $sessionHash): FoundationChatbotResponse
    {
        if (in_array($state, [ComplaintChatState::Completed, ComplaintChatState::Cancelled], true)) {
            return new FoundationChatbotResponse(
                answer: 'Percakapan ini sudah berakhir. Pilih Mulai Lagi untuk membuka sesi penjelasan baru.',
                state: $state->value,
                suggestedActions: $this->actions([ComplaintChatAction::Restart]),
            );
        }

        if ($state === ComplaintChatState::RedirectToForm) {
            return new FoundationChatbotResponse(
                answer: 'Silakan buka formulir resmi atau mulai lagi bila ingin melihat penjelasan lain.',
                state: $state->value,
                suggestedActions: $this->actions([ComplaintChatAction::Finish, ComplaintChatAction::Restart]),
                redirectUrl: route('complaints.create'),
                redirectLabel: 'Buka Form Pengaduan',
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
            feature: AiFeature::ComplaintChatbotFoundation->value,
            userContent: Str::limit($this->redactor->redact($message), 500, ''),
            systemInstruction: $this->prompt->systemInstruction(),
            context: $this->context(),
            schema: $this->schema(),
            model: config('ai.models.complaint_chatbot_foundation') ?: null,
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
            state: ComplaintChatState::ExplainProcess->value,
            suggestedActions: $suggestedActions !== [] ? $suggestedActions : $this->mainActions(),
            fallbackUsed: $response->fallbackUsed,
            fallbackReason: $response->fallbackReason,
        );
    }

    private function keywordAction(string $message): ?ComplaintChatAction
    {
        $message = Str::lower($message);

        return match (true) {
            str_contains($message, 'anonim') => ComplaintChatAction::ChooseAnonymous,
            str_contains($message, 'kontak'), str_contains($message, 'identitas') => ComplaintChatAction::IncludeContact,
            str_contains($message, 'cara'), str_contains($message, 'alur'), str_contains($message, 'proses') => ComplaintChatAction::ExplainProcess,
            str_contains($message, 'form'), str_contains($message, 'kirim') => ComplaintChatAction::OpenForm,
            default => null,
        };
    }

    private function fallback(string $reason): FoundationChatbotResponse
    {
        return new FoundationChatbotResponse(
            answer: 'Jawaban AI sedang tidak tersedia. Anda tetap dapat memilih penjelasan proses atau membuka formulir pengaduan resmi.',
            state: ComplaintChatState::ExplainProcess->value,
            suggestedActions: $this->mainActions(),
            fallbackUsed: true,
            fallbackReason: $reason,
        );
    }

    /** @return array<int, array{title: string, content: string}> */
    private function context(): array
    {
        return [[
            'title' => 'Proses pengaduan resmi',
            'content' => 'Pengguna dapat memilih anonim atau beridentitas. Kontak bersifat opsional. Formulir meminta jenis, kategori, judul, kronologi faktual, lampiran opsional, dan pernyataan. Tiket hanya dibuat setelah formulir resmi dikirim. Admin memverifikasi status dan mencatat tindak lanjut secara terpisah dari laporan asli.',
        ]];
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

            $action = ComplaintChatAction::tryFrom((string) ($item['action'] ?? ''));
            if ($action === null || in_array($action, [ComplaintChatAction::Finish, ComplaintChatAction::Cancel, ComplaintChatAction::Restart], true)) {
                return null;
            }
            $actions[] = new FoundationSuggestedAction($action->value, $action->label());
        }

        return array_slice($actions, 0, 4);
    }

    /** @param array<int, ComplaintChatAction> $actions
     * @return array<int, FoundationSuggestedAction>
     */
    private function actions(array $actions): array
    {
        return array_map(
            fn (ComplaintChatAction $action) => new FoundationSuggestedAction($action->value, $action->label()),
            $actions,
        );
    }

    /** @return array<int, FoundationSuggestedAction> */
    private function mainActions(): array
    {
        return $this->actions([
            ComplaintChatAction::ChooseAnonymous,
            ComplaintChatAction::IncludeContact,
            ComplaintChatAction::ExplainProcess,
            ComplaintChatAction::OpenForm,
        ]);
    }
}
