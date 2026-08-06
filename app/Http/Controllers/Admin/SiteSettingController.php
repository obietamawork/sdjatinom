<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingRequest;
use App\Services\Settings\SiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    /**
     * Show the form for editing site settings.
     */
    public function edit(SiteSettingService $settings): View
    {
        $settings = $settings->get();

        return view('admin.site-settings.edit', compact('settings'));
    }

    /**
     * Update site settings.
     */
    public function update(UpdateSiteSettingRequest $request, SiteSettingService $settingsService): RedirectResponse
    {
        $data = $request->validated();

        $settingsService->update($data);

        return redirect()->route('admin.site-settings.edit')
            ->with('success', 'Pengaturan situs berhasil diperbarui.');
    }
}
