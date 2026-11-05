<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Ai\AiHealthService;
use App\Services\Dashboard\DashboardService;
use App\Services\Settings\SiteSettingService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard.
     */
    public function index(DashboardService $dashboardService, SiteSettingService $settingsService, AiHealthService $aiHealth): View
    {
        $aiStatus = $aiHealth->status();
        $stats = $dashboardService->getStats();
        $serviceQueue = $dashboardService->getServiceQueue();
        $upcomingAgendas = $dashboardService->getUpcomingAgendas();
        $activeAnnouncements = $dashboardService->getActiveAnnouncements();
        $recentPosts = $dashboardService->getRecentPosts();
        $siteSettings = $settingsService->get();

        return view('admin.dashboard', compact(
            'stats',
            'serviceQueue',
            'aiStatus',
            'upcomingAgendas',
            'activeAnnouncements',
            'recentPosts',
            'siteSettings'
        ));
    }
}
