<?php

namespace App\Http\Controllers;

use App\Models\GalleryAlbum;
use Illuminate\View\View;

class PublicPhotoGalleryController extends Controller
{
    public function index(): View
    {
        $albums = GalleryAlbum::published()
            ->withCount(['photos' => function ($q) {
                $q->where('is_public', true);
            }])
            ->ordered()
            ->paginate(12);

        return view('public.photo-gallery.index', compact('albums'));
    }

    public function show(GalleryAlbum $galleryAlbum): View
    {
        if (! $galleryAlbum->isPubliclyVisible()) {
            abort(404);
        }

        $photos = $galleryAlbum->photos()
            ->where('is_public', true)
            ->orderBy('sort_order')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('public.photo-gallery.show', compact('galleryAlbum', 'photos'));
    }
}
