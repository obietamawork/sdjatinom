<?php

namespace App\Services\Ai\Features;

use App\Data\Ai\AiRequest;
use App\Enums\AiFeature;
use App\Services\Ai\AiManager;
use Illuminate\Support\Str;

class ContentAssistantService
{
    public const ACTIONS = [
        'correct_spelling',
        'improve_grammar',
        'make_formal',
        'simplify',
        'summarize',
        'expand',
        'suggest_titles',
        'meta_description',
        'flag_ambiguous_facts',
        'flag_personal_data',
        'suggest_alt_text',
    ];

    /**
     * @var array<string, string>
     */
    private const LABELS = [
        'correct_spelling' => 'Perbaiki ejaan',
        'improve_grammar' => 'Rapikan tata bahasa',
        'make_formal' => 'Buat lebih formal',
        'simplify' => 'Sederhanakan',
        'summarize' => 'Ringkas',
        'expand' => 'Kembangkan',
        'suggest_titles' => 'Sarankan judul',
        'meta_description' => 'Buat meta description',
        'flag_ambiguous_facts' => 'Tandai fakta ambigu',
        'flag_personal_data' => 'Tandai data pribadi',
        'suggest_alt_text' => 'Sarankan alt text',
    ];

    public function __construct(private readonly AiManager $ai) {}

    /**
     * @return array<string, mixed>
     */
    public function assist(string $action, string $text, ?string $sessionHash = null): array
    {
        $response = $this->ai->generate(new AiRequest(
            feature: AiFeature::ContentAssistant->value,
            userContent: Str::limit($text, 6000, ''),
            systemInstruction: $this->systemInstruction($action),
            schema: $this->schema(),
            metadata: [
                'session_hash' => $sessionHash,
                'assistant_action' => $action,
            ],
        ));

        if (! $response->success) {
            return [
                'success' => false,
                'message' => $response->textOutput ?: 'Asisten konten sementara tidak dapat membuat saran. Coba lagi atau lanjutkan penyuntingan manual.',
                'original_text' => $text,
                'suggested_text' => '',
                'warnings' => [],
                'fallback_reason' => $response->fallbackReason ?? $response->errorCategory,
            ];
        }

        $suggestedText = trim((string) ($response->structuredData['suggested_text'] ?? ''));

        if ($suggestedText === '') {
            return [
                'success' => false,
                'message' => 'AI belum mengembalikan saran yang dapat digunakan. Coba aksi lain atau perbaiki teks secara manual.',
                'original_text' => $text,
                'suggested_text' => '',
                'warnings' => ['Output AI kosong atau tidak sesuai format.'],
                'fallback_reason' => 'empty_structured_output',
            ];
        }

        return [
            'success' => true,
            'message' => 'Saran berhasil dibuat. Tinjau dan edit sebelum digunakan.',
            'original_text' => $text,
            'suggested_text' => $suggestedText,
            'warnings' => $response->structuredData['warnings'] ?? [],
            'fallback_reason' => $response->fallbackReason,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function actionLabels(): array
    {
        return self::LABELS;
    }

    private function systemInstruction(string $action): string
    {
        $label = self::LABELS[$action] ?? 'Bantu perbaiki konten';

        return implode("\n", [
            'Anda adalah asisten editorial CMS SD Negeri 1 Jatinom.',
            "Tugas: {$label}.",
            'Bahasa utama adalah Bahasa Indonesia yang ramah, resmi, dan mudah dipahami orang tua siswa.',
            'Jangan menambahkan fakta spesifik yang tidak ada pada teks asli.',
            'Jangan menerbitkan, menyimpan, atau mengubah status konten.',
            'Jika ada data pribadi atau fakta ambigu, tuliskan di warnings.',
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
                'suggested_text' => 'string',
                'warnings' => 'array',
                'suggested_actions' => 'array',
            ],
            'required' => ['suggested_text', 'warnings', 'suggested_actions'],
            'max_lengths' => [
                'suggested_text' => 5000,
            ],
            'max_output_length' => 7000,
            'defaults' => [
                'warnings' => [],
                'suggested_actions' => [],
            ],
        ];
    }
}
