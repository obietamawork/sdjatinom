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

        $sources = collect();

        $sources = $sources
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
