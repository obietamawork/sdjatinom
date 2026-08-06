<?php

namespace App\Http\Controllers;

use App\Services\Settings\SiteSettingService;

class ContactController extends Controller
{
    /**
     * Display the contact page.
     */
    public function index(SiteSettingService $settings)
    {
        $siteSettings = $settings->get();

        return view('contact.index', compact('siteSettings'));
    }
}
