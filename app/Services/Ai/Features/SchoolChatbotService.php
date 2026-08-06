<?php

namespace App\Services\Ai\Features;

use App\Data\Ai\AiRequest;
use App\Enums\AiFeature;
use App\Services\Ai\AiManager;
use Illuminate\Support\Str;

class SchoolChatbotService
{
    public function __construct(
        private readonly GroundedContentRetrievalService $retrieval,
        private readonly AiManager $ai,
    ) {}

    /**
     * @return array{answer: string, sources: array<int, array<string, string>>, fallback_used: bool, fallback_reason?: string|null}
     */
    public function answer(string $question, ?string $sessionHash = null): array
    {
        if (! (bool) config('ai.features.grounded_retrieval', false)) {
            return [
                'answer' => 'Fitur bantuan AI sedang tidak diaktifkan.',
                'sources' => [],
                'fallback_used' => true,
                'fallback_reason' => 'grounded_retrieval_disabled',
            ];
        }

        $sources = $this->retrieval->search($question);
        $sourceLinksEnabled = (bool) config('ai.features.source_links', false);

        if ($sources === []) {
            return [
                'answer' => 'Maaf, informasi tersebut belum tersedia pada website sekolah. Silakan menghubungi pihak SD Negeri 1 Jatinom.',
                'sources' => [],
                'fallback_used' => true,
                'fallback_reason' => 'no_grounded_sources',
            ];
        }

        $response = $this->ai->generate(new AiRequest(
            feature: AiFeature::SchoolChatbot->value,
            userContent: Str::limit($question, 1000, ''),
            systemInstruction: $this->systemInstruction(),
            context: $this->retrieval->toContext($sources),
            schema: $this->schema(),
            metadata: [
                'session_hash' => $sessionHash,
            ],
        ));

        if (! $response->success) {
            return [
                'answer' => $response->textOutput,
                'sources' => $sourceLinksEnabled ? collect($sources)->map->toArray()->values()->all() : [],
                'fallback_used' => true,
                'fallback_reason' => $response->fallbackReason ?? $response->errorCategory,
            ];
        }

        $answer = $response->structuredData['answer'] ?? $response->textOutput;

        return [
            'answer' => trim((string) $answer),
            'sources' => $sourceLinksEnabled ? collect($sources)->map->toArray()->values()->all() : [],
            'fallback_used' => $response->fallbackUsed,
            'fallback_reason' => $response->fallbackReason,
        ];
    }

    private function systemInstruction(): string
    {
        return implode("\n", [
            'Anda adalah asisten informasi resmi SD Negeri 1 Jatinom.',
            'Jawab dalam Bahasa Indonesia yang hangat, ringkas, dan profesional.',
            'Gunakan hanya konteks resmi yang diberikan aplikasi.',
            'Jika konteks tidak cukup, katakan bahwa informasi belum tersedia di website sekolah.',
            'Jangan membuat data, jadwal, keputusan PPDB, atau status pengaduan.',
            'Balas hanya JSON valid sesuai schema.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            'fields' => [
                'answer' => 'string',
                'suggested_actions' => 'array',
                'sources' => 'array',
                'confidence' => 'string',
            ],
            'required' => ['answer', 'suggested_actions'],
            'enums' => [
                'confidence' => ['low', 'medium', 'high'],
            ],
            'max_lengths' => [
                'answer' => 1200,
            ],
            'max_output_length' => 3000,
            'defaults' => [
                'suggested_actions' => [],
                'sources' => [],
            ],
        ];
    }
}
