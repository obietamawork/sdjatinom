<?php

namespace App\Services\Ai\Features;

use App\Data\Ai\AiRequest;
use App\Enums\AiFeature;
use App\Services\Ai\AiManager;
use Illuminate\Support\Str;

class ContentAssistantService
{
    /**
     * 'improve' is the single general-purpose action surfaced as the main
     * "Rekomendasi AI" button (ejaan + tata bahasa + kejelasan sekaligus,
     * dengan fakta ambigu/data pribadi otomatis ditandai di warnings).
     * The remaining actions are field-specific and surfaced as small
     * secondary buttons next to their own field (title/meta/alt text),
     * not as a dropdown of near-duplicate choices.
     */
    public const ACTIONS = [
        'improve',
        'suggest_titles',
        'meta_description',
        'suggest_alt_text',
    ];

    /**
     * @var array<string, string>
     */
    private const LABELS = [
        'improve' => 'Rekomendasi AI',
        'suggest_titles' => 'Sarankan judul',
        'meta_description' => 'Buat meta description',
        'suggest_alt_text' => 'Sarankan alt text',
    ];

    /**
     * Output budget per task. A full rewrite of a 6,000-character article needs
     * room for the whole text plus JSON; short tasks stay cheap.
     */
    private const OUTPUT_TOKENS = [
        'improve' => 3200,
        'suggest_titles' => 400,
        'meta_description' => 300,
        'suggest_alt_text' => 200,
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
            model: config('ai.models.content_assistant') ?: null,
            maxTokens: self::OUTPUT_TOKENS[$action] ?? null,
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
        $taskLines = match ($action) {
            'improve' => [
                'Tugas: berikan satu rekomendasi perbaikan menyeluruh untuk teks ini sekaligus —',
                'perbaiki ejaan, rapikan tata bahasa, buat nada lebih formal dan sopan, dan sederhanakan',
                'kalimat yang bertele-tele — tanpa mengubah fakta atau maksud aslinya.',
            ],
            'suggest_titles' => [
                'Tugas: sarankan 3 alternatif judul singkat yang menarik dan sesuai isi teks.',
                'Tuliskan sebagai daftar bernomor (1., 2., 3.) di dalam suggested_text.',
            ],
            'meta_description' => [
                'Tugas: buat satu meta description ringkas (maksimal 155 karakter) yang merangkum isi',
                'teks untuk hasil pencarian, dalam satu kalimat utuh.',
            ],
            'suggest_alt_text' => [
                'Tugas: sarankan satu teks alternatif (alt text) gambar yang singkat dan deskriptif,',
                'berdasarkan konteks isi teks yang diberikan (bukan menebak isi file gambar).',
            ],
            default => ['Tugas: bantu perbaiki konten.'],
        };

        return implode("\n", [
            'Anda adalah asisten editorial CMS SD Negeri 1 Jatinom.',
            ...$taskLines,
            'Bahasa utama adalah Bahasa Indonesia yang ramah, resmi, dan mudah dipahami orang tua siswa.',
            'Jangan menambahkan fakta spesifik yang tidak ada pada teks asli.',
            'Jangan menerbitkan, menyimpan, atau mengubah status konten.',
            'Selalu periksa apakah teks memuat data pribadi (NIK, nomor telepon pribadi, alamat rumah',
            'individu) atau fakta yang ambigu/tidak jelas sumbernya, dan tuliskan di warnings jika ada.',
            'Balas hanya JSON valid sesuai schema.',
        ]);
    }

    /**
     * Suggested actions are not used here: the admin applies text manually.
     *
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            'fields' => [
                'suggested_text' => 'string',
                'warnings' => 'array',
            ],
            'required' => ['suggested_text', 'warnings'],
            'max_lengths' => [
                'suggested_text' => 7000,
            ],
            'max_output_length' => 9000,
            'defaults' => [
                'warnings' => [],
            ],
        ];
    }
}
