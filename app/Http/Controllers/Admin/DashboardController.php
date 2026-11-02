<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardService;
use App\Services\Settings\SiteSettingService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard.
     */
    public function index(DashboardService $dashboardService, SiteSettingService $settingsService): View
    {
        $stats = $dashboardService->getStats();
        $serviceQueue = $dashboardService->getServiceQueue();
        $upcomingAgendas = $dashboardService->getUpcomingAgendas();
        $activeAnnouncements = $dashboardService->getActiveAnnouncements();
        $recentPosts = $dashboardService->getRecentPosts();
        $siteSettings = $settingsService->get();

        return view('admin.dashboard', compact(
            'stats',
            'serviceQueue',
            'upcomingAgendas',
            'activeAnnouncements',
            'recentPosts',
            'siteSettings'
        ));
    }
}
