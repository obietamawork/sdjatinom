<?php

namespace App\Services\PublicWebsite;

use App\Models\Achievement;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Download;
use App\Models\Facility;
use App\Models\GalleryAlbum;
use App\Models\GalleryVideo;
use App\Models\Page;
use App\Models\Post;
use App\Models\StaffMember;
use Illuminate\Support\Collection;

class SitemapService
{
    /** @return Collection<int, array{url: string, last_modified: ?string}> */
    public function entries(): Collection
    {
        $entries = collect([
            $this->entry(route('home')),
            $this->entry(route('posts.index')),
            $this->entry(route('announcements.index')),
            $this->entry(route('agendas.index')),
            $this->entry(route('staff-members.index')),
            $this->entry(route('facilities.index')),
            $this->entry(route('achievements.index')),
            $this->entry(route('downloads.index')),
            $this->entry(route('photo-gallery.index')),
            $this->entry(route('video-gallery.index')),
            $this->entry(route('pages.index')),
            $this->entry(route('contact.index')),
            $this->entry(route('privacy.index')),
            $this->entry(route('ppdb.index')),
            $this->entry(route('complaints.index')),
        ]);

        $this->appendModels($entries, Page::published()->get(['slug', 'updated_at']), 'pages.show');
        $this->appendModels($entries, Post::published()->whereHas('category', fn ($query) => $query->where('is_active', true))->get(['slug', 'updated_at']), 'posts.show');
        $this->appendModels($entries, Announcement::currentlyVisible()->get(['slug', 'updated_at']), 'announcements.show');
        $this->appendModels($entries, Agenda::published()->get(['slug', 'updated_at']), 'agendas.show');
        $this->appendModels($entries, StaffMember::publiclyVisible()->get(['slug', 'updated_at']), 'staff-members.show');
        $this->appendModels($entries, Facility::publiclyVisible()->get(['slug', 'updated_at']), 'facilities.show');
        $this->appendModels($entries, Achievement::publiclyVisible()->get(['slug', 'updated_at']), 'achievements.show');
        $this->appendModels($entries, Download::publiclyVisible()->get(['slug', 'updated_at']), 'downloads.show');
        $this->appendModels($entries, GalleryAlbum::publiclyVisible()->get(['slug', 'updated_at']), 'photo-gallery.show');
        $this->appendModels($entries, GalleryVideo::publiclyVisible()->get(['slug', 'updated_at']), 'video-gallery.show');

        return $entries->unique('url')->values();
    }

    /** @param Collection<int, array{url: string, last_modified: ?string}> $entries */
    private function appendModels(Collection $entries, Collection $models, string $routeName): void
    {
        foreach ($models as $model) {
            $entries->push($this->entry(route($routeName, $model), $model->updated_at?->toAtomString()));
        }
    }

    /** @return array{url: string, last_modified: ?string} */
    private function entry(string $url, ?string $lastModified = null): array
    {
        return ['url' => $url, 'last_modified' => $lastModified];
    }
}
