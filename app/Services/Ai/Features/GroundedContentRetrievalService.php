<?php

namespace App\Services\Ai\Features;

use App\Data\Ai\AiSource;
use App\Models\Achievement;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Download;
use App\Models\Facility;
use App\Models\Page;
use App\Models\Post;
use App\Models\PpdbPeriod;
use App\Models\SiteSetting;
use App\Models\StaffMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class GroundedContentRetrievalService
{
    /**
     * @return array<int, AiSource>
     */
    public function search(string $query, int $limit = 5): array
    {
        $normalized = trim(Str::squish($query));

        if ($normalized === '') {
            return [];
        }

        $terms = $this->terms($normalized);
        if ($terms === []) {
            return [];
        }

        $sources = $this->navigationSources($normalized);

        $sources = $sources
            ->merge($this->ppdbPeriod($normalized))
            ->merge($this->siteSettings($terms))
            ->merge($this->pages($terms))
            ->merge($this->posts($terms))
            ->merge($this->announcements($terms))
            ->merge($this->agendas($terms))
            ->merge($this->staffMembers($terms))
            ->merge($this->facilities($terms))
            ->merge($this->achievements($terms))
            ->merge($this->downloads($terms));

        if ($sources->isEmpty()) {
            $sources = $sources->merge($this->officialSchoolContext($normalized));
        }

        return $sources
            ->sortByDesc(fn (AiSource $source) => $source->score)
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Resolve common public information intents before searching content.
     *
     * Navigation sources are authoritative even when the related CMS module
     * has no records yet, so the chatbot can still guide visitors to the
     * correct page instead of claiming that the information is unavailable.
     */
    public function navigationIntent(string $query): ?string
    {
        $normalized = Str::lower(Str::squish($query));

        $intents = [
            'staff' => ['guru', 'staf', 'tenaga pendidik', 'pengajar'],
            'ppdb' => ['ppdb', 'penerimaan peserta didik', 'pendaftaran', 'mendaftar', 'daftar siswa', 'daftar sekolah', 'daftar anak', 'murid baru'],
            'complaint' => ['pengaduan', 'kritik', 'saran', 'keluhan', 'laporan', 'melapor', 'mengadu', 'aduan', 'komplain', 'aspirasi', 'masalah sekolah', 'masalah di sekolah'],
            'news' => ['berita', 'artikel', 'kabar'],
            'announcements' => ['pengumuman'],
            'agenda' => ['agenda', 'jadwal kegiatan'],
            'facilities' => ['fasilitas', 'sarana', 'prasarana'],
            'achievements' => ['prestasi', 'penghargaan'],
            'downloads' => ['unduhan', 'download', 'dokumen'],
            'photo_gallery' => ['galeri foto', 'foto sekolah'],
            'video_gallery' => ['galeri video', 'video sekolah'],
            'contact' => ['kontak', 'alamat', 'telepon', 'nomor sekolah', 'email sekolah', 'hubungi'],
            'greeting' => ['halo', 'hai', 'assalamualaikum', 'selamat pagi', 'selamat siang', 'selamat sore', 'selamat malam'],
        ];

        foreach ($intents as $intent => $keywords) {
            if (Str::contains($normalized, $keywords)) {
                return $intent;
            }
        }

        return null;
    }

    /**
     * Resolve requests that should open a transactional public service instead
     * of spending an AI call on ordinary navigation.
     */
    public function directServiceIntent(string $query): ?string
    {
        $normalized = Str::lower(Str::squish($query));
        $intent = $this->navigationIntent($normalized);

        if (! in_array($intent, ['ppdb', 'complaint'], true)) {
            return null;
        }

        $exactRequests = match ($intent) {
            'ppdb' => ['ppdb', 'pendaftaran', 'daftar ppdb', 'pendaftaran ppdb'],
            'complaint' => ['pengaduan', 'keluhan', 'lapor', 'buat pengaduan'],
        };

        if (in_array($normalized, $exactRequests, true)) {
            return $intent;
        }

        $actionPhrases = match ($intent) {
            'ppdb' => [
                'ingin mendaftar',
                'ingin daftar',
                'mau mendaftar',
                'mau daftar',
                'hendak mendaftar',
                'melakukan pendaftaran',
                'mulai pendaftaran',
                'cara mendaftar',
                'cara daftar',
                'daftarkan anak',
                'mendaftarkan anak',
            ],
            'complaint' => [
                'ingin melapor',
                'ingin melaporkan',
                'mau melapor',
                'mau melaporkan',
                'hendak melapor',
                'cara melapor',
                'cara mengadu',
                'ingin mengadu',
                'mau mengadu',
                'melaporkan masalah',
                'laporkan masalah',
                'masalah sekolah',
                'masalah di sekolah',
                'buat pengaduan',
                'kirim pengaduan',
            ],
        };

        return Str::contains($normalized, $actionPhrases) ? $intent : null;
    }

    /**
     * @return Collection<int, AiSource>
     */
    private function navigationSources(string $query): Collection
    {
        $intent = $this->navigationIntent($query);

        if ($intent === null) {
            return collect();
        }

        $sources = [
            'greeting' => [
                'title' => 'SD Negeri 1 Jatinom',
                'type' => 'Informasi sekolah',
                'url' => route('contact.index'),
                'excerpt' => 'Ini adalah layanan informasi resmi SD Negeri 1 Jatinom. Informasi kontak sekolah tersedia pada halaman Kontak.',
            ],
            'staff' => [
                'title' => 'Guru dan Staf',
                'type' => 'Direktori sekolah',
                'url' => route('staff-members.index'),
                'excerpt' => 'Daftar guru dan staf resmi SD Negeri 1 Jatinom dapat dilihat pada halaman Guru dan Staf.',
            ],
            'ppdb' => [
                'title' => 'PPDB',
                'type' => 'Layanan sekolah',
                'url' => route('ppdb.index'),
                'excerpt' => 'Halaman PPDB memuat informasi persyaratan, jadwal, alur pendaftaran, dan formulir resmi jika periode pendaftaran tersedia.',
            ],
            'complaint' => [
                'title' => 'Kritik, Saran, dan Pengaduan',
                'type' => 'Layanan sekolah',
                'url' => route('complaints.index'),
                'excerpt' => 'Halaman Kritik, Saran, dan Pengaduan memuat penjelasan privasi dan formulir resmi untuk mengirim laporan.',
            ],
            'news' => [
                'title' => 'Berita',
                'type' => 'Informasi sekolah',
                'url' => route('posts.index'),
                'excerpt' => 'Berita dan artikel resmi sekolah tersedia pada halaman Berita.',
            ],
            'announcements' => [
                'title' => 'Pengumuman',
                'type' => 'Informasi sekolah',
                'url' => route('announcements.index'),
                'excerpt' => 'Pengumuman resmi sekolah tersedia pada halaman Pengumuman.',
            ],
            'agenda' => [
                'title' => 'Agenda',
                'type' => 'Informasi sekolah',
                'url' => route('agendas.index'),
                'excerpt' => 'Agenda dan jadwal kegiatan resmi sekolah tersedia pada halaman Agenda.',
            ],
            'facilities' => [
                'title' => 'Fasilitas',
                'type' => 'Informasi sekolah',
                'url' => route('facilities.index'),
                'excerpt' => 'Informasi sarana dan prasarana sekolah tersedia pada halaman Fasilitas.',
            ],
            'achievements' => [
                'title' => 'Prestasi',
                'type' => 'Informasi sekolah',
                'url' => route('achievements.index'),
                'excerpt' => 'Prestasi resmi sekolah tersedia pada halaman Prestasi.',
            ],
            'downloads' => [
                'title' => 'Unduhan',
                'type' => 'Layanan sekolah',
                'url' => route('downloads.index'),
                'excerpt' => 'Dokumen dan berkas publik sekolah tersedia pada halaman Unduhan.',
            ],
            'photo_gallery' => [
                'title' => 'Galeri Foto',
                'type' => 'Media sekolah',
                'url' => route('photo-gallery.index'),
                'excerpt' => 'Dokumentasi foto kegiatan sekolah tersedia pada halaman Galeri Foto.',
            ],
            'video_gallery' => [
                'title' => 'Galeri Video',
                'type' => 'Media sekolah',
                'url' => route('video-gallery.index'),
                'excerpt' => 'Video resmi sekolah tersedia pada halaman Galeri Video.',
            ],
            'contact' => [
                'title' => 'Kontak SD Negeri 1 Jatinom',
                'type' => 'Informasi sekolah',
                'url' => route('contact.index'),
                'excerpt' => 'Alamat, telepon, email, jam layanan, dan tautan resmi sekolah tersedia pada halaman Kontak.',
            ],
        ];

        $source = $sources[$intent];

        return collect([new AiSource(
            title: $source['title'],
            type: $source['type'],
            url: $source['url'],
            excerpt: $source['excerpt'],
            score: 50,
        )]);
    }

    public function primaryNavigationSource(string $query): ?AiSource
    {
        return $this->navigationSources($query)->first();
    }

    /**
     * @return Collection<int, AiSource>
     */
    private function ppdbPeriod(string $query): Collection
    {
        if ($this->navigationIntent($query) !== 'ppdb') {
            return collect();
        }

        $period = PpdbPeriod::query()->active()->latest('starts_at')->first();
        if ($period === null) {
            return collect();
        }

        $content = collect([
            "Periode: {$period->name}",
            "Tahun ajaran: {$period->school_year}",
            "Status: {$period->timingLabel()}",
            'Mulai: '.$period->starts_at->format('d-m-Y H:i'),
            'Selesai: '.$period->ends_at->format('d-m-Y H:i'),
            $period->quota ? "Kuota: {$period->quota}" : null,
            $period->description ? 'Keterangan: '.Str::squish(strip_tags($period->description)) : null,
            'Persyaratan: '.Str::squish(strip_tags($period->requirements)),
        ])->filter()->implode("\n");

        return collect([new AiSource(
            title: $period->name,
            type: 'Periode PPDB',
            url: route('ppdb.index'),
            excerpt: Str::limit($content, 1800, ''),
            score: 70,
        )]);
    }

    /**
     * @return Collection<int, AiSource>
     */
    private function officialSchoolContext(string $query): Collection
    {
        if (! $this->isGeneralSchoolQuestion($query)) {
            return collect();
        }

        $setting = SiteSetting::query()->first();
        $schoolName = $setting?->school_name ?: 'SD Negeri 1 Jatinom';
        $shortName = $setting?->school_short_name ?: 'SDN 1 Jatinom';

        $content = collect([
            "Nama sekolah: {$schoolName}",
            "Nama singkat: {$shortName}",
            'Asisten ini adalah asisten informasi resmi website sekolah.',
            $setting?->tagline ? "Tagline: {$setting->tagline}" : null,
            $setting?->principal_name ? "Kepala sekolah: {$setting->principal_name}" : null,
            $setting?->address ? "Alamat: {$setting->address}" : null,
            $setting?->phone ? "Telepon: {$setting->phone}" : null,
            $setting?->email ? "Email: {$setting->email}" : null,
            $setting?->office_hours ? "Jam layanan: {$setting->office_hours}" : null,
            $setting?->meta_description,
        ])->filter()->implode("\n");

        return collect([
            new AiSource(
                title: $schoolName,
                type: 'Informasi sekolah',
                url: route('contact.index'),
                excerpt: $content,
                score: 20,
            ),
        ]);
    }

    private function isGeneralSchoolQuestion(string $query): bool
    {
        $normalized = Str::lower($query);

        return Str::contains($normalized, [
            'halo',
            'hai',
            'assalamualaikum',
            'dengan siapa',
            'siapa kamu',
            'kamu siapa',
            'ini sekolah apa',
            'sekolah apa',
            'sekolah jatinom',
            'sd jatinom',
            'sdn jatinom',
            'sdn 1 jatinom',
            'sd negeri jatinom',
            'sd negeri 1 jatinom',
            'nama sekolah',
            'profil sekolah',
            'alamat sekolah',
            'kontak sekolah',
        ]);
    }

    /**
     * @param  array<int, AiSource>  $sources
     * @return array<int, array{title: string, content: string}>
     */
    public function toContext(array $sources): array
    {
        return collect($sources)
            ->take((int) config('ai.max_context_blocks', 5))
            ->map(fn (AiSource $source) => [
                'title' => "{$source->type}: {$source->title}",
                'content' => Str::limit($source->excerpt, 1200, ''),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function terms(string $query): array
    {
        return collect(preg_split('/\s+/', Str::lower($query)) ?: [])
            ->map(fn (string $term) => trim($term))
            ->filter(fn (string $term) => mb_strlen($term) >= 3)
            ->unique()
            ->take(8)
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, AiSource>
     */
    private function siteSettings(array $terms): Collection
    {
        $setting = SiteSetting::query()->first();

        if ($setting === null) {
            return collect();
        }

        $content = collect([
            $setting->school_name,
            $setting->school_short_name,
            $setting->tagline,
            $setting->principal_name ? "Kepala sekolah: {$setting->principal_name}" : null,
            $setting->address ? "Alamat: {$setting->address}" : null,
            $setting->phone ? "Telepon: {$setting->phone}" : null,
            $setting->email ? "Email: {$setting->email}" : null,
            $setting->office_hours ? "Jam layanan: {$setting->office_hours}" : null,
            $setting->meta_description,
        ])->filter()->implode("\n");

        $score = $this->score($terms, $content);

        if ($score === 0) {
            return collect();
        }

        return collect([
            new AiSource(
                title: $setting->school_name ?: 'Informasi Sekolah',
                type: 'Informasi sekolah',
                url: route('contact.index'),
                excerpt: $content,
                score: $score + 2,
            ),
        ]);
    }

    /**
     * @return Collection<int, AiSource>
     */
    private function pages(array $terms): Collection
    {
        return Page::query()
            ->published()
            ->where(fn (Builder $query) => $this->applyLikeTerms($query, ['title', 'excerpt', 'content'], $terms))
            ->limit(10)
            ->get()
            ->map(fn (Page $page) => new AiSource(
                title: $page->title,
                type: 'Halaman',
                url: route('pages.show', $page),
                excerpt: $this->excerpt([$page->title, $page->excerpt, $page->content]),
                score: $this->score($terms, implode(' ', [$page->title, $page->excerpt, $page->content])),
            ));
    }

    /**
     * @return Collection<int, AiSource>
     */
    private function posts(array $terms): Collection
    {
        return Post::query()
            ->with('category')
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->published()
            ->where(fn (Builder $query) => $this->applyLikeTerms($query, ['title', 'excerpt', 'content'], $terms))
            ->limit(10)
            ->get()
            ->map(fn (Post $post) => new AiSource(
                title: $post->title,
                type: 'Berita',
                url: route('posts.show', $post),
                excerpt: $this->excerpt([$post->title, $post->excerpt, $post->content]),
                score: $this->score($terms, implode(' ', [$post->title, $post->excerpt, $post->content])),
            ));
    }

    /**
     * @return Collection<int, AiSource>
     */
    private function announcements(array $terms): Collection
    {
        return Announcement::query()
            ->currentlyVisible()
            ->where(fn (Builder $query) => $this->applyLikeTerms($query, ['title', 'summary', 'content'], $terms))
            ->limit(10)
            ->get()
            ->map(fn (Announcement $announcement) => new AiSource(
                title: $announcement->title,
                type: 'Pengumuman',
                url: route('announcements.show', $announcement),
                excerpt: $this->excerpt([$announcement->title, $announcement->summary, $announcement->content]),
                score: $this->score($terms, implode(' ', [$announcement->title, $announcement->summary, $announcement->content])),
            ));
    }

    /**
     * @return Collection<int, AiSource>
     */
    private function agendas(array $terms): Collection
    {
        return Agenda::query()
            ->published()
            ->where(fn (Builder $query) => $this->applyLikeTerms($query, ['title', 'summary', 'description', 'location'], $terms))
            ->limit(10)
            ->get()
            ->map(fn (Agenda $agenda) => new AiSource(
                title: $agenda->title,
                type: 'Agenda',
                url: route('agendas.show', $agenda),
                excerpt: $this->excerpt([$agenda->title, $agenda->summary, $agenda->description, $agenda->location]),
                score: $this->score($terms, implode(' ', [$agenda->title, $agenda->summary, $agenda->description, $agenda->location])),
            ));
    }

    /**
     * @return Collection<int, AiSource>
     */
    private function staffMembers(array $terms): Collection
    {
        return StaffMember::query()
            ->publiclyVisible()
            ->where(fn (Builder $query) => $this->applyLikeTerms($query, ['name', 'position', 'subject_or_duty', 'education', 'bio'], $terms))
            ->limit(10)
            ->get()
            ->map(fn (StaffMember $staffMember) => new AiSource(
                title: $staffMember->name,
                type: 'Guru dan staf',
                url: route('staff-members.show', $staffMember),
                excerpt: $this->excerpt([$staffMember->name, $staffMember->position, $staffMember->subject_or_duty, $staffMember->education, $staffMember->bio]),
                score: $this->score($terms, implode(' ', [$staffMember->name, $staffMember->position, $staffMember->subject_or_duty, $staffMember->education, $staffMember->bio])),
            ));
    }

    /**
     * @return Collection<int, AiSource>
     */
    private function facilities(array $terms): Collection
    {
        return Facility::query()
            ->publiclyVisible()
            ->where(fn (Builder $query) => $this->applyLikeTerms($query, ['name', 'summary', 'description', 'location'], $terms))
            ->limit(10)
            ->get()
            ->map(fn (Facility $facility) => new AiSource(
                title: $facility->name,
                type: 'Fasilitas',
                url: route('facilities.show', $facility),
                excerpt: $this->excerpt([$facility->name, $facility->summary, $facility->description, $facility->location]),
                score: $this->score($terms, implode(' ', [$facility->name, $facility->summary, $facility->description, $facility->location])),
            ));
    }

    /**
     * @return Collection<int, AiSource>
     */
    private function achievements(array $terms): Collection
    {
        return Achievement::query()
            ->publiclyVisible()
            ->where(fn (Builder $query) => $this->applyLikeTerms($query, ['title', 'recipient_name', 'organizer', 'summary', 'description'], $terms))
            ->limit(10)
            ->get()
            ->map(fn (Achievement $achievement) => new AiSource(
                title: $achievement->title,
                type: 'Prestasi',
                url: route('achievements.show', $achievement),
                excerpt: $this->excerpt([$achievement->title, $achievement->recipient_name, $achievement->organizer, $achievement->summary, $achievement->description]),
                score: $this->score($terms, implode(' ', [$achievement->title, $achievement->recipient_name, $achievement->organizer, $achievement->summary, $achievement->description])),
            ));
    }

    /**
     * @return Collection<int, AiSource>
     */
    private function downloads(array $terms): Collection
    {
        return Download::query()
            ->publiclyVisible()
            ->where(fn (Builder $query) => $this->applyLikeTerms($query, ['title', 'description', 'original_name'], $terms))
            ->limit(10)
            ->get()
            ->map(fn (Download $download) => new AiSource(
                title: $download->title,
                type: 'Unduhan',
                url: route('downloads.show', $download),
                excerpt: $this->excerpt([$download->title, $download->description, $download->original_name]),
                score: $this->score($terms, implode(' ', [$download->title, $download->description, $download->original_name])),
            ));
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, string>  $terms
     */
    private function applyLikeTerms(Builder $query, array $columns, array $terms): void
    {
        foreach ($terms as $term) {
            $query->orWhere(function (Builder $nested) use ($columns, $term) {
                foreach ($columns as $column) {
                    $nested->orWhere($column, 'like', "%{$term}%");
                }
            });
        }
    }

    /**
     * @param  array<int, string|null>  $parts
     */
    private function excerpt(array $parts): string
    {
        return Str::limit(Str::squish(strip_tags(implode(' ', array_filter($parts)))), 900);
    }

    /**
     * @param  array<int, string>  $terms
     */
    private function score(array $terms, string $content): int
    {
        $haystack = Str::lower($content);

        return collect($terms)->sum(fn (string $term) => Str::contains($haystack, $term) ? 1 : 0);
    }
}
