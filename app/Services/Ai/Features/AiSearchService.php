<?php

namespace App\Services\Ai\Features;

use App\Data\Ai\AiRequest;
use App\Enums\AiFeature;
use App\Services\Ai\AiManager;
use Illuminate\Support\Str;

class AiSearchService
{
    public function __construct(
        private readonly GroundedContentRetrievalService $retrieval,
        private readonly AiManager $ai,
    ) {}

    /**
     * @return array{query: string, summary: string|null, results: array<int, array<string, string>>, ai_used: bool, fallback_used: bool, fallback_reason?: string|null}
     */
    public function search(string $query, ?string $sessionHash = null): array
    {
        $results = collect($this->retrieval->search($query, 10))
            ->map->toArray()
            ->values()
            ->all();

        if ($results === []) {
            return [
                'query' => $query,
                'summary' => null,
                'results' => [],
                'ai_used' => false,
                'fallback_used' => true,
                'fallback_reason' => 'no_database_results',
            ];
        }

        $response = $this->ai->generate(new AiRequest(
            feature: AiFeature::AiSearch->value,
            userContent: Str::limit($query, 500, ''),
            systemInstruction: $this->systemInstruction(),
            context: collect($results)->take(5)->map(fn (array $source) => [
                'title' => "{$source['type']}: {$source['title']}",
                'content' => Str::limit($source['excerpt'], 800, ''),
            ])->all(),
            schema: $this->schema(),
            metadata: [
                'session_hash' => $sessionHash,
            ],
        ));

        return [
            'query' => (string) (($response->structuredData['normalized_query'] ?? null) ?: $query),
            'summary' => $response->success ? (string) ($response->structuredData['summary'] ?? '') : null,
            'results' => $results,
            'ai_used' => $response->success,
            'fallback_used' => ! $response->success,
            'fallback_reason' => $response->success ? null : ($response->fallbackReason ?? $response->errorCategory),
        ];
    }

    private function systemInstruction(): string
    {
        return implode("\n", [
            'Anda membantu merangkum hasil pencarian website SD Negeri 1 Jatinom.',
            'Database Laravel tetap menjadi sumber hasil yang otoritatif.',
            'Tulis summary 1-3 kalimat dalam Bahasa Indonesia yang natural, langsung menjawab apa yang dicari pengguna berdasarkan konteks.',
            'Jangan menyalin teks konteks apa adanya dan jangan menulis URL atau Markdown.',
            'Jangan menambahkan hasil baru di luar konteks.',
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
                'normalized_query' => 'string',
                'summary' => 'string',
                'suggested_actions' => 'array',
            ],
            'required' => ['normalized_query', 'summary', 'suggested_actions'],
            'max_lengths' => [
                'normalized_query' => 120,
                'summary' => 700,
            ],
            'max_output_length' => 1600,
            'defaults' => [
                'suggested_actions' => [],
            ],
        ];
    }
}
