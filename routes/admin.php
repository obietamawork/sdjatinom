<?php

use App\Http\Controllers\Admin\AchievementController;
use App\Http\Controllers\Admin\AgendaController;
use App\Http\Controllers\Admin\AiContentAssistantController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DownloadController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\GalleryAlbumController;
use App\Http\Controllers\Admin\GalleryPhotoController;
use App\Http\Controllers\Admin\GalleryVideoController;
use App\Http\Controllers\Admin\HeroSlideController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\StaffMemberController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| All admin routes are protected by the auth middleware.
| The login page is accessible to guests only.
|
*/

Route::prefix('admin')->name('admin.')->group(function () {
    // Guest routes (login page)
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'create'])
            ->name('login');
        Route::post('login', [AuthController::class, 'store'])
            ->name('login.store');
    });

    // Authenticated routes
    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'destroy'])
            ->name('logout');

        Route::get('/', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::post('ai/content-assistant', AiContentAssistantController::class)
            ->name('ai.content-assistant');

        // Pages CMS
        Route::resource('pages', PageController::class)
            ->except(['show']);

        // Categories CMS
        Route::resource('categories', CategoryController::class)
            ->except(['show']);

        // Posts CMS
        Route::resource('posts', PostController::class)
            ->except(['show']);

        // Announcements CMS
        Route::resource('announcements', AnnouncementController::class)
            ->except(['show']);

        // Staff Members CMS
        Route::resource('staff-members', StaffMemberController::class)
            ->except(['show']);

        // Agendas CMS
        Route::resource('agendas', AgendaController::class)
            ->except(['show']);

        // Facilities CMS
        Route::resource('facilities', FacilityController::class)
            ->except(['show']);

        // Achievements CMS
        Route::resource('achievements', AchievementController::class)
            ->except(['show']);

        // Downloads CMS
        Route::resource('downloads', DownloadController::class)
            ->except(['show']);

        // Site Settings
        Route::get('site-settings', [SiteSettingController::class, 'edit'])
            ->name('site-settings.edit');
        Route::put('site-settings', [SiteSettingController::class, 'update'])
            ->name('site-settings.update');

        // Homepage carousel CMS
        Route::resource('hero-slides', HeroSlideController::class)
            ->except(['show']);

        // Gallery Albums CMS
        Route::resource('gallery-albums', GalleryAlbumController::class)
            ->except(['show']);

        // Gallery Photos CMS (nested)
        Route::resource('gallery-albums.photos', GalleryPhotoController::class)
            ->except(['show'])
            ->parameters(['photos' => 'galleryPhoto'])
            ->scoped();

        // Gallery Videos CMS
        Route::resource('gallery-videos', GalleryVideoController::class)
            ->except(['show']);
    });
});
