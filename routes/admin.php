<?php

use App\Http\Controllers\Admin\AchievementController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\AgendaController;
use App\Http\Controllers\Admin\AiContentAssistantController;
use App\Http\Controllers\Admin\AiUsageLogController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ComplaintController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DownloadController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\GalleryAlbumController;
use App\Http\Controllers\Admin\GalleryPhotoController;
use App\Http\Controllers\Admin\GalleryVideoController;
use App\Http\Controllers\Admin\HeroSlideController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\PpdbApplicantController;
use App\Http\Controllers\Admin\PpdbPeriodController;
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
        Route::get('lupa-kata-sandi', [PasswordResetController::class, 'requestForm'])
            ->name('password.request');
        Route::post('lupa-kata-sandi', [PasswordResetController::class, 'sendResetLink'])
            ->middleware('throttle:3,1')
            ->name('password.email');
        Route::get('reset-kata-sandi/{token}', [PasswordResetController::class, 'resetForm'])
            ->name('password.reset');
        Route::post('reset-kata-sandi', [PasswordResetController::class, 'reset'])
            ->middleware('throttle:5,1')
            ->name('password.update');
        Route::get('pemulihan-kode', [PasswordResetController::class, 'recoveryCodeForm'])
            ->name('password.recovery');
        Route::post('pemulihan-kode', [PasswordResetController::class, 'resetWithRecoveryCode'])
            ->middleware('throttle:5,15')
            ->name('password.recovery.update');
    });

    // Authenticated routes
    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'destroy'])
            ->name('logout');

        Route::get('/', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('profile', [AdminProfileController::class, 'edit'])
            ->name('profile.edit');
        Route::put('profile', [AdminProfileController::class, 'update'])
            ->name('profile.update');
        Route::post('profile/kode-pemulihan', [AdminProfileController::class, 'generateRecoveryCodes'])
            ->middleware('throttle:5,1')
            ->name('profile.recovery-codes');

        Route::post('ai/content-assistant', AiContentAssistantController::class)
            ->name('ai.content-assistant');
        Route::get('ai/usage', [AiUsageLogController::class, 'index'])
            ->name('ai-usage.index');
        Route::post('ai/usage/test', [AiUsageLogController::class, 'test'])
            ->middleware('throttle:5,1')
            ->name('ai-usage.test');

        Route::prefix('ppdb')->name('ppdb.')->group(function () {
            Route::resource('periods', PpdbPeriodController::class)->except('show');

            Route::get('recap/print', [PpdbApplicantController::class, 'printRecap'])
                ->name('recap.print');
            Route::get('applicants', [PpdbApplicantController::class, 'index'])
                ->name('applicants.index');
            Route::get('applicants/{applicant}', [PpdbApplicantController::class, 'show'])
                ->name('applicants.show');
            Route::patch('applicants/{applicant}/status', [PpdbApplicantController::class, 'updateStatus'])
                ->name('applicants.status.update');
            Route::get('applicants/{applicant}/documents/{document}', [PpdbApplicantController::class, 'downloadDocument'])
                ->name('applicants.documents.download');
            Route::get('applicants/{applicant}/print', [PpdbApplicantController::class, 'printApplicant'])
                ->name('applicants.print');
        });

        Route::prefix('complaints')->name('complaints.')->controller(ComplaintController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{ticket}', 'show')->name('show');
            Route::patch('/{ticket}/status', 'updateStatus')->name('status.update');
            Route::post('/{ticket}/follow-ups', 'storeFollowUp')->name('follow-ups.store');
            Route::get('/{ticket}/attachment', 'downloadAttachment')->name('attachment.download');
        });

        // Pages CMS
        Route::get('pages/{page}/preview', [PageController::class, 'preview'])->name('pages.preview');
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
