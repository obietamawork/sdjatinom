<?php

namespace App\Services\Dashboard;

use App\Enums\AchievementStatus;
use App\Enums\AgendaStatus;
use App\Enums\AnnouncementStatus;
use App\Enums\ComplaintStatus;
use App\Enums\DownloadStatus;
use App\Enums\PpdbApplicantStatus;
use App\Models\Achievement;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Download;
use App\Models\Facility;
use App\Models\Page;
use App\Models\Post;
use App\Models\PpdbApplicant;
use App\Models\StaffMember;

class DashboardService
{
    /**
     * Get PPDB and complaint counts that still need an admin's attention.
     *
     * @return array<string, int>
     */
    public function getServiceQueue(): array
    {
        return [
            'newComplaints' => ComplaintTicket::where('status', ComplaintStatus::Received)->count(),
            'openComplaints' => ComplaintTicket::whereIn('status', [
                ComplaintStatus::Verified,
                ComplaintStatus::InProgress,
            ])->count(),
            'newApplicants' => PpdbApplicant::where('status', PpdbApplicantStatus::Submitted)->count(),
            'reviewApplicants' => PpdbApplicant::whereIn('status', [
                PpdbApplicantStatus::UnderReview,
                PpdbApplicantStatus::NeedsRevision,
                PpdbApplicantStatus::Verified,
            ])->count(),
        ];
    }

    /**
     * Get all dashboard statistics with a single pass per model.
     *
     * @return array<string, mixed>
     */
    public function getStats(): array
    {
        $now = now();

        return [
            // Totals
            'totalPages' => Page::count(),
            'totalPosts' => Post::count(),
            'totalCategories' => Category::count(),
            'totalAnnouncements' => Announcement::count(),
            'totalAgendas' => Agenda::count(),
            'totalStaffMembers' => StaffMember::count(),
            'totalFacilities' => Facility::count(),
            'totalAchievements' => Achievement::count(),
            'totalDownloads' => Download::count(),

            // Published counts
            'publishedPosts' => Post::where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', $now)
                ->count(),
            'draftPosts' => Post::where('status', 'draft')->count(),
            'publishedAchievements' => Achievement::where('status', AchievementStatus::Published)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', $now)
                ->count(),
            'publishedDownloads' => Download::where('status', DownloadStatus::Published)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', $now)
                ->count(),

            // Active announcements
            'activeAnnouncements' => Announcement::where('status', AnnouncementStatus::Published)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', $now)
                ->where(function ($q) use ($now) {
                    $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
                })
                ->where(function ($q) use ($now) {
                    $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
                })
                ->count(),

            // Upcoming agendas
            'upcomingAgendas' => Agenda::where('status', AgendaStatus::Published)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', $now)
                ->where('starts_at', '>=', $now)
                ->count(),

            // Active staff (public)
            'publicStaffCount' => StaffMember::where('is_active', true)
                ->where('is_public', true)
                ->count(),

            // Active facilities (public)
            'publicFacilitiesCount' => Facility::where('is_active', true)
                ->where('is_public', true)
                ->count(),
        ];
    }

    /**
     * Get upcoming agendas (max 5).
     */
    public function getUpcomingAgendas(int $limit = 5)
    {
        $now = now();

        return Agenda::where('status', AgendaStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $now)
            ->where('starts_at', '>=', $now->subHours(1))
            ->orderBy('starts_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Get active announcements (max 5, pinned first).
     */
    public function getActiveAnnouncements(int $limit = 5)
    {
        $now = now();

        return Announcement::where('status', AnnouncementStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $now)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->orderBy('is_pinned', 'desc')
            ->orderBy('starts_at', 'desc')
            ->orderBy('published_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get recent posts (max 5).
     */
    public function getRecentPosts(int $limit = 5)
    {
        return Post::with(['category', 'author'])
            ->latest('updated_at')
            ->limit($limit)
            ->get();
    }
}
