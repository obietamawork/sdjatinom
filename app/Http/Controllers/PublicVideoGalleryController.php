<?php

namespace App\Http\Controllers;

use App\Models\GalleryVideo;
use Illuminate\View\View;

class PublicVideoGalleryController extends Controller
{
    public function index(): View
    {
        $videos = GalleryVideo::published()
            ->ordered()
            ->paginate(12);

        return view('public.video-gallery.index', compact('videos'));
    }

    public function show(GalleryVideo $galleryVideo): View
    {
        if (! $galleryVideo->isPubliclyVisible()) {
            abort(404);
        }

        return view('public.video-gallery.show', compact('galleryVideo'));
    }
}
