<?php

use App\Http\Controllers\ComplaintChatbotFoundationController;
use App\Http\Controllers\ComplaintChatEntryController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PpdbChatbotFoundationController;
use App\Http\Controllers\PpdbChatEntryController;
use App\Http\Controllers\PpdbController;
use App\Http\Controllers\PublicAchievementController;
use App\Http\Controllers\PublicAgendaController;
use App\Http\Controllers\PublicAnnouncementController;
use App\Http\Controllers\PublicDownloadController;
use App\Http\Controllers\PublicFacilityController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\PublicPhotoGalleryController;
use App\Http\Controllers\PublicPostController;
use App\Http\Controllers\PublicSchoolChatbotController;
use App\Http\Controllers\PublicSearchController;
use App\Http\Controllers\PublicStaffMemberController;
use App\Http\Controllers\PublicVideoGalleryController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/kebijakan-privasi', fn () => view('privacy.index'))->name('privacy.index');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', function () {
    $sitemap = route('sitemap');

    return response("User-agent: *\nDisallow: /admin\nDisallow: /ppdb/lacak\nDisallow: /pengaduan/lacak\nSitemap: {$sitemap}\n", 200)
        ->header('Content-Type', 'text/plain; charset=UTF-8');
})->name('robots');

// Public pages: index (grid of published pages) and detail
Route::get('/halaman', [PublicPageController::class, 'index'])->name('pages.index');
Route::get('/halaman/{page:slug}', [PublicPageController::class, 'show'])
    ->name('pages.show');

// Public news routes
Route::get('/berita', [PublicPostController::class, 'index'])
    ->name('posts.index');
Route::get('/berita/{post:slug}', [PublicPostController::class, 'show'])
    ->name('posts.show');
Route::get('/berita/kategori/{category:slug}', [PublicPostController::class, 'category'])
    ->name('posts.category');

// Public announcement routes
Route::get('/pengumuman', [PublicAnnouncementController::class, 'index'])
    ->name('announcements.index');
Route::get('/pengumuman/{announcement:slug}', [PublicAnnouncementController::class, 'show'])
    ->name('announcements.show');

// Public agenda routes
Route::get('/agenda', [PublicAgendaController::class, 'index'])
    ->name('agendas.index');
Route::get('/agenda/{agenda:slug}', [PublicAgendaController::class, 'show'])
    ->name('agendas.show');

// Public staff member routes
Route::get('/guru-dan-staf', [PublicStaffMemberController::class, 'index'])
    ->name('staff-members.index');
Route::get('/guru-dan-staf/{staffMember:slug}', [PublicStaffMemberController::class, 'show'])
    ->name('staff-members.show');

// Public facility routes
Route::get('/fasilitas', [PublicFacilityController::class, 'index'])
    ->name('facilities.index');
Route::get('/fasilitas/{facility:slug}', [PublicFacilityController::class, 'show'])
    ->name('facilities.show');

// Public achievement routes
Route::get('/prestasi', [PublicAchievementController::class, 'index'])
    ->name('achievements.index');
Route::get('/prestasi/{achievement:slug}', [PublicAchievementController::class, 'show'])
    ->name('achievements.show');

// Public download routes
Route::get('/unduhan', [PublicDownloadController::class, 'index'])
    ->name('downloads.index');
Route::get('/unduhan/{download:slug}', [PublicDownloadController::class, 'show'])
    ->name('downloads.show');
Route::get('/unduhan/{download:slug}/file', [PublicDownloadController::class, 'file'])
    ->name('downloads.file');

// Public contact route
Route::get('/kontak', [ContactController::class, 'index'])->name('contact.index');

// Standard criticism, suggestion, and complaint workflow
Route::prefix('pengaduan')->name('complaints.')->controller(ComplaintController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/kirim', 'create')->name('create');
    Route::post('/kirim', 'store')->middleware('throttle:10,10')->name('store');
    Route::get('/berhasil', 'success')->name('success');
    Route::get('/lacak', 'tracking')->name('tracking');
    Route::post('/lacak', 'track')->middleware('throttle:10,1')->name('track');
});

// Standard PPDB workflow
Route::prefix('ppdb')->name('ppdb.')->controller(PpdbController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/daftar', 'create')->name('create');
    Route::post('/daftar', 'store')->middleware('throttle:30,10')->name('store');
    Route::get('/tinjau', 'review')->name('review');
    Route::post('/kirim', 'submit')->middleware('throttle:30,10')->name('submit');
    Route::get('/berhasil', 'success')->name('success');
    Route::get('/lacak', 'tracking')->name('tracking');
    Route::post('/lacak', 'track')->middleware('throttle:10,1')->name('track');
});

// Public AI-assisted search and school information chatbot
Route::get('/cari', PublicSearchController::class)
    ->middleware('throttle:30,1')
    ->name('search.index');
Route::post('/chatbot/sekolah', PublicSchoolChatbotController::class)
    ->middleware('throttle:20,1')
    ->name('chatbot.school');
Route::post('/chatbot/ppdb', PpdbChatbotFoundationController::class)
    ->middleware('throttle:20,1')
    ->name('chatbot.ppdb');
Route::post('/chatbot/ppdb/isi', PpdbChatEntryController::class)
    ->middleware('throttle:20,1')
    ->name('chatbot.ppdb.entry');
Route::post('/chatbot/pengaduan', ComplaintChatbotFoundationController::class)
    ->middleware('throttle:20,1')
    ->name('chatbot.complaint');
Route::post('/chatbot/pengaduan/isi', ComplaintChatEntryController::class)
    ->middleware('throttle:20,1')
    ->name('chatbot.complaint.entry');

// Public photo gallery routes
Route::get('/galeri-foto', [PublicPhotoGalleryController::class, 'index'])
    ->name('photo-gallery.index');
Route::get('/galeri-foto/{galleryAlbum:slug}', [PublicPhotoGalleryController::class, 'show'])
    ->name('photo-gallery.show');

// Public video gallery routes
Route::get('/galeri-video', [PublicVideoGalleryController::class, 'index'])
    ->name('video-gallery.index');
Route::get('/galeri-video/{galleryVideo:slug}', [PublicVideoGalleryController::class, 'show'])
    ->name('video-gallery.show');

// Admin routes inherit the 'web' middleware group
require __DIR__.'/admin.php';
