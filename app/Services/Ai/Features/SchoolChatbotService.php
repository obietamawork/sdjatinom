<?php

namespace App\Services\Ai\Features;

use App\Data\Ai\AiRequest;
use App\Enums\AiFeature;
use App\Enums\ComplaintChatEntryAction;
use App\Enums\PpdbChatEntryAction;
use App\Enums\PublicChatbotTool;
use App\Services\Ai\AiManager;
use App\Services\Ai\AiSensitiveDataRedactor;
use Illuminate\Support\Str;

class SchoolChatbotService
{
    /**
     * Turns (question + answer) kept as conversation memory per session.
     */
    public const MEMORY_TURNS = 3;

    /**
     * Intent => [answer label, public page name] for category list answers.
     */
    private const CATEGORY_LABELS = [
        'staff' => ['Guru dan staf', 'Guru dan Staf'],
        'news' => ['Berita terbaru', 'Berita'],
        'announcements' => ['Pengumuman yang berlaku', 'Pengumuman'],
        'agenda' => ['Agenda mendatang', 'Agenda'],
        'facilities' => ['Fasilitas', 'Fasilitas'],
        'achievements' => ['Prestasi', 'Prestasi'],
        'downloads' => ['Dokumen unduhan', 'Unduhan'],
    ];

    public function __construct(
        private readonly GroundedContentRetrievalService $retrieval,
        private readonly AiManager $ai,
        private readonly AiSensitiveDataRedactor $redactor,
    ) {}

    /**
     * @param  array<int, array{role: string, content: string}>  $history  Earlier turns, oldest first, already redacted.
     * @return array<string, mixed>
     */
    public function answer(string $question, ?string $sessionHash = null, array $history = []): array
    {
        $navigationIntent = $this->retrieval->navigationIntent($question);
        $directServiceIntent = $this->retrieval->directServiceIntent($question);

        if ($directServiceIntent !== null) {
            return $this->directServiceAnswer($directServiceIntent);
        }

        if (! (bool) config('ai.features.grounded_retrieval', false)) {
            if ($navigationIntent !== null) {
                return $this->navigationFallback($navigationIntent, $question);
            }

            return [
                'answer' => 'Fitur bantuan AI sedang tidak diaktifkan.',
                'sources' => [],
                'fallback_used' => true,
                'fallback_reason' => 'grounded_retrieval_disabled',
            ];
        }

        $sources = $this->retrieval->search($question);

        // A follow-up ("di mana letaknya?") has no keywords of its own; search with the previous question too.
        $previousQuestion = collect($history)->where('role', 'user')->last()['content'] ?? null;
        if ($sources === [] && $previousQuestion !== null) {
            $sources = $this->retrieval->search($previousQuestion.' '.$question);
        }

        $sourceLinksEnabled = (bool) config('ai.features.source_links', false);

        if ($sources === []) {
            return $this->conversationalAnswer($question, $sessionHash, $history);
        }

        $response = $this->ai->generate(new AiRequest(
            feature: AiFeature::SchoolChatbot->value,
            userContent: $this->forProvider($question),
            systemInstruction: $this->systemInstruction(),
            context: $this->retrieval->toContext($sources),
            schema: $this->schema(),
            metadata: [
                'session_hash' => $sessionHash,
            ],
            history: $history,
        ));

        if (! $response->success) {
            return [
                'answer' => $this->fallbackAnswer($navigationIntent) ?? $response->textOutput,
                'sources' => $sourceLinksEnabled ? collect($sources)->map->toArray()->values()->all() : [],
                'fallback_used' => true,
                'fallback_reason' => $response->fallbackReason ?? $response->errorCategory,
            ];
        }

        $answer = $response->structuredData['answer'] ?? $response->textOutput;

        if ($navigationIntent !== null && $this->isUnavailableAnswer((string) $answer)) {
            $answer = $this->fallbackAnswer($navigationIntent) ?? $answer;
        }

        $answer = $this->cleanAnswerFormatting((string) $answer);

        return [
            'answer' => trim((string) $answer),
            'sources' => $sourceLinksEnabled ? collect($sources)->map->toArray()->values()->all() : [],
            'fallback_used' => $response->fallbackUsed,
            'fallback_reason' => $response->fallbackReason,
        ];
    }

    /**
     * No school record matches (greetings, "kamu AI?", vague questions). The AI may
     * converse and guide, but it only receives the public service map, so it has
     * no school facts it could state or invent from.
     *
     * @return array<string, mixed>
     */
    private function conversationalAnswer(string $question, ?string $sessionHash, array $history = []): array
    {
        $unavailable = [
            'answer' => 'Maaf, informasi tersebut belum tersedia pada website sekolah. Silakan menghubungi pihak SD Negeri 1 Jatinom.',
            'sources' => [],
            'fallback_used' => true,
            'fallback_reason' => 'no_grounded_sources',
        ];

        $response = $this->ai->generate(new AiRequest(
            feature: AiFeature::SchoolChatbot->value,
            userContent: $this->forProvider($question),
            systemInstruction: $this->conversationalInstruction(),
            context: [['title' => 'Layanan website resmi', 'content' => $this->serviceMap()]],
            schema: $this->schema(),
            metadata: [
                'session_hash' => $sessionHash,
            ],
            history: $history,
        ));

        $answer = $response->success
            ? $this->cleanAnswerFormatting((string) ($response->structuredData['answer'] ?? ''))
            : '';

        if ($answer === '') {
            return $unavailable;
        }

        return [
            'answer' => $answer,
            'sources' => [],
            'fallback_used' => $response->fallbackUsed,
            'fallback_reason' => $response->fallbackReason,
        ];
    }

    /**
     * @return array{answer: string, sources: array<int, array<string, string>>, fallback_used: bool, fallback_reason: string}
     */
    private function navigationFallback(string $intent, ?string $question = null): array
    {
        $sources = $this->retrieval->search($question ?? $intent);

        return [
            'answer' => $this->fallbackAnswer($intent) ?? 'Silakan gunakan menu informasi resmi sekolah.',
            'sources' => config('ai.features.source_links', false)
                ? collect($sources)->map->toArray()->values()->all()
                : [],
            'fallback_used' => true,
            'fallback_reason' => 'grounded_retrieval_disabled',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function directServiceAnswer(string $intent): array
    {
        $workflow = match ($intent) {
            'ppdb' => (bool) config('ai.features.ppdb_chatbot_foundation', false) ? [
                'tool' => PublicChatbotTool::PpdbRegistration->value,
                'action' => PpdbChatEntryAction::Start->value,
            ] : null,
            'complaint' => (bool) config('ai.features.complaint_chatbot_foundation', false) ? [
                'tool' => PublicChatbotTool::ComplaintSubmission->value,
                'action' => ComplaintChatEntryAction::Start->value,
            ] : null,
            default => null,
        };

        return [
            'answer' => $workflow === null
                ? 'Layanan percakapan ini sedang tidak aktif. Silakan gunakan formulir resmi sekolah.'
                : match ($intent) {
                    'ppdb' => 'Baik, saya akan memulai pengisian PPDB melalui chat. Setiap jawaban akan divalidasi oleh server dan tidak diserahkan kepada AI.',
                    'complaint' => 'Baik, saya akan memulai pengaduan melalui chat. Tiket hanya dibuat setelah Anda meninjau dan mengonfirmasi laporan.',
                },
            'sources' => [],
            'fallback_used' => false,
            'fallback_reason' => null,
            'workflow' => $workflow,
        ];
    }

    private function fallbackAnswer(?string $intent): ?string
    {
        // Without AI, a list question is still answered from the database.
        $titles = $this->retrieval->categoryTitles($intent);
        $category = self::CATEGORY_LABELS[$intent] ?? null;

        if ($titles !== [] && $category !== null) {
            [$label, $page] = $category;

            return "{$label} yang tercatat di website sekolah: ".implode(', ', $titles).". Detail lengkap ada di halaman {$page}.";
        }

        return match ($intent) {
            'greeting' => 'Halo! Selamat datang di layanan informasi resmi SD Negeri 1 Jatinom. Ada yang bisa kami bantu?',
            'staff' => 'Informasi guru dan staf dapat dilihat pada halaman Guru dan Staf resmi SD Negeri 1 Jatinom.',
            'ppdb' => 'Informasi PPDB tersedia di halaman PPDB. Untuk mengecek status pendaftaran, buka menu Lacak Status PPDB dan masukkan kode pelacakan dari bukti pendaftaran. Data pribadi tidak dapat dicek lewat chat.',
            'complaint' => 'Pengaduan dapat dikirim melalui halaman Kritik, Saran, dan Pengaduan, boleh anonim. Untuk mengecek status laporan, buka menu Lacak Pengaduan dan masukkan kode pelacakan dari bukti pengiriman.',
            'news' => 'Berita dan artikel terbaru dapat dilihat pada halaman Berita resmi SD Negeri 1 Jatinom.',
            'announcements' => 'Pengumuman resmi sekolah dapat dilihat pada halaman Pengumuman.',
            'agenda' => 'Agenda dan jadwal kegiatan dapat dilihat pada halaman Agenda resmi sekolah.',
            'facilities' => 'Informasi fasilitas sekolah dapat dilihat pada halaman Fasilitas.',
            'achievements' => 'Informasi prestasi sekolah dapat dilihat pada halaman Prestasi.',
            'downloads' => 'Dokumen publik sekolah dapat dilihat pada halaman Unduhan.',
            'photo_gallery' => 'Dokumentasi foto sekolah dapat dilihat pada halaman Galeri Foto.',
            'video_gallery' => 'Video resmi sekolah dapat dilihat pada halaman Galeri Video.',
            'contact' => 'Informasi alamat dan kontak sekolah dapat dilihat pada halaman Kontak resmi SD Negeri 1 Jatinom.',
            default => null,
        };
    }

    private function isUnavailableAnswer(string $answer): bool
    {
        return Str::contains(Str::lower($answer), [
            'belum tersedia',
            'tidak tersedia',
            'tidak ditemukan',
            'tidak ada informasi',
        ]);
    }

    private function cleanAnswerFormatting(string $answer): string
    {
        $answer = preg_replace('/\[([^\]]+)\]\((?:https?:\/\/|\/)[^)]+\)/u', '$1', $answer) ?? $answer;
        $answer = str_replace(['**', '__'], '', $answer);

        return trim(preg_replace('/^\s*[-*]\s+/m', '', $answer) ?? $answer);
    }

    private function systemInstruction(): string
    {
        return implode("\n", [
            'Anda adalah asisten informasi resmi SD Negeri 1 Jatinom.',
            'Jawab dalam Bahasa Indonesia yang hangat, ringkas, dan profesional.',
            'Gunakan hanya konteks resmi yang diberikan aplikasi.',
            'Jika konteks memuat daftar data (misalnya fasilitas, guru, atau prestasi), sebutkan isinya secara ringkas, lalu arahkan ke halaman terkait untuk detail.',
            'Jika konteks berisi tautan navigasi resmi, arahkan pengguna ke halaman tersebut dan jangan mengatakan informasi belum tersedia.',
            'Jangan gunakan Markdown atau menulis URL di field answer; tautan resmi hanya dikirim melalui field sources.',
            'Jika konteks tidak cukup, katakan bahwa informasi belum tersedia di website sekolah.',
            'Jangan membuat data, jadwal, keputusan PPDB, atau status pengaduan.',
            'Balas hanya JSON valid sesuai schema.',
        ]);
    }

    /**
     * The visitor's text as sent to the provider: NIK, phone, and email removed.
     */
    public function forProvider(string $text): string
    {
        return Str::limit($this->redactor->redact($text), 1000, '');
    }

    private function conversationalInstruction(): string
    {
        return implode("\n", [
            'Anda adalah asisten AI resmi website SD Negeri 1 Jatinom.',
            'Jawab dalam Bahasa Indonesia yang hangat, ringkas (maksimal 3 kalimat), dan profesional.',
            'Pertanyaan ini tidak cocok dengan data sekolah mana pun di website.',
            'Anda boleh membalas sapaan, menjelaskan bahwa Anda asisten AI website sekolah, menjelaskan apa saja yang bisa ditanyakan, menanyakan maksud pengguna, dan mengarahkan ke layanan pada konteks.',
            'Jangan menyebut fakta apa pun tentang sekolah (nama orang, jadwal, biaya, alamat, prestasi, aturan) karena tidak ada data sekolah yang diberikan.',
            'Jika pengguna meminta informasi sekolah yang spesifik, katakan bahwa informasinya belum tersedia di website, lalu sarankan layanan terkait atau menghubungi sekolah.',
            'Jangan membuat keputusan PPDB atau status pengaduan.',
            'Jangan gunakan Markdown atau menulis URL.',
            'Balas hanya JSON valid sesuai schema.',
        ]);
    }

    /**
     * Public pages and chat services the assistant may point to. Contains no school facts.
     */
    private function serviceMap(): string
    {
        return implode("\n", [
            'Halaman Sekolah: profil, sejarah, visi misi, struktur organisasi.',
            'Berita, Pengumuman, dan Agenda kegiatan sekolah.',
            'Guru dan Staf, Fasilitas, Prestasi, dan Unduhan dokumen publik.',
            'Galeri Foto dan Galeri Video.',
            'PPDB: informasi pendaftaran siswa baru, formulir, dan lacak status dengan kode pelacakan.',
            'Kritik, Saran, dan Pengaduan: bisa anonim, dengan kode pelacakan.',
            'Kontak sekolah dan Pencarian.',
            'Di chat ini, menu "Pendaftaran PPDB" dan "Pengaduan" bisa memandu pengisian langkah demi langkah.',
        ]);
    }

    /**
     * Only the answer is used; links come from the database, not the model.
     *
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            'fields' => [
                'answer' => 'string',
            ],
            'required' => ['answer'],
            'max_lengths' => [
                'answer' => 1200,
            ],
            'max_output_length' => 3000,
        ];
    }
}
