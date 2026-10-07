<?php

namespace App\Services\PublicWebsite;

use App\Models\Achievement;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Facility;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\GalleryVideo;
use App\Models\HeroSlide;
use App\Models\Page;
use App\Models\Post;
use App\Services\Settings\SiteSettingService;

class HomepageService
{
    /**
     * Get all data needed for the homepage.
     */
    public function getData(SiteSettingService $settings): array
    {
        $siteSettings = $settings->get();

        return [
            'siteSettings' => $siteSettings,
            'schoolName' => $settings->schoolName(),
            'tagline' => $settings->getValue('tagline'),
            'heroDescription' => 'Situs resmi SD Negeri 1 Jatinom, Kecamatan Jatinom, Kabupaten Wonogiri. Informasi kegiatan, pengumuman, agenda, dan layanan sekolah.',
            'heroSlides' => $this->getHeroSlides(),
            'hasProfilePage' => $this->hasPublishedProfilePage(),
            'latestPosts' => $this->getLatestPosts(),
            'activeAnnouncements' => $this->getActiveAnnouncements(),
            'upcomingAgendas' => $this->getUpcomingAgendas(),
            'featuredAchievements' => $this->getFeaturedAchievements(),
            'featuredFacilities' => $this->getFeaturedFacilities(),
            'recentAlbums' => $this->getRecentAlbums(),
            'recentPhotos' => $this->getRecentGalleryPhotos(),
            'recentVideos' => $this->getRecentVideos(),
        ];
    }

    /**
     * Get hero carousel slides from dedicated homepage highlights.
     */
    private function getHeroSlides()
    {
        $maxSlides = config('media.hero_carousel.max_slides', 5);

        return HeroSlide::active()
            ->ordered()
            ->take($maxSlides)
            ->get();
    }

    /**
     * Check if profil-sekolah page is published and visible.
     */
    private function hasPublishedProfilePage(): bool
    {
        $page = Page::where('slug', 'profil-sekolah')->first();

        return $page && $page->isPubliclyVisible();
    }

    /**
     * Get the latest published posts.
     */
    private function getLatestPosts()
    {
        return Post::with(['category', 'author'])
            ->whereHas('category', fn ($q) => $q->active())
            ->published()
            ->latestPublished()
            ->take(4)
            ->get();
    }

    /**
     * Get active announcements (pinned first).
     */
    private function getActiveAnnouncements()
    {
        return Announcement::with('author')
            ->currentlyVisible()
            ->publicOrdered()
            ->take(3)
            ->get();
    }

    /**
     * Get upcoming and ongoing agendas.
     */
    private function getUpcomingAgendas()
    {
        $now = now();

        return Agenda::with('author')
            ->published()
            ->where(function ($q) {
                $q->where('starts_at', '>', now())
                    ->orWhere(function ($q2) {
                        $q2->where('starts_at', '<=', now())
                            ->where(function ($q3) {
                                $q3->whereNull('ends_at')
                                    ->orWhere('ends_at', '>=', now());
                            });
                    });
            })
            ->orderByRaw('CASE WHEN starts_at <= ? THEN 0 ELSE 1 END', [$now])
            ->orderBy('starts_at', 'asc')
            ->take(3)
            ->get();
    }

    /**
     * Get featured achievements.
     */
    private function getFeaturedAchievements()
    {
        return Achievement::publiclyVisible()
            ->featured()
            ->latest()
            ->take(3)
            ->get();
    }

    /**
     * Get featured facilities.
     */
    private function getFeaturedFacilities()
    {
        return Facility::publiclyVisible()
            ->ordered()
            ->take(3)
            ->get();
    }

    /**
     * Get recent published gallery albums.
     */
    private function getRecentAlbums()
    {
        return GalleryAlbum::published()
            ->withCount(['photos' => fn ($q) => $q->where('is_public', true)])
            ->ordered()
            ->take(3)
            ->get();
    }

    /**
     * Get recent public gallery photos for homepage gallery strip.
     */
    private function getRecentGalleryPhotos()
    {
        return GalleryPhoto::where('is_public', true)
            ->whereHas('album', fn ($q) => $q->published())
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();
    }

    /**
     * Get recent published videos.
     */
    private function getRecentVideos()
    {
        return GalleryVideo::published()
            ->ordered()
            ->take(3)
            ->get();
    }
}
