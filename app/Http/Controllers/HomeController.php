<?php

namespace App\Http\Controllers;

use App\Services\PublicWebsite\HomepageService;
use App\Services\Settings\SiteSettingService;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Display the homepage with all sections.
     */
    public function __invoke(HomepageService $homepageService, SiteSettingService $settings): View
    {
        $data = $homepageService->getData($settings);

        return view('welcome', $data);
    }
}
