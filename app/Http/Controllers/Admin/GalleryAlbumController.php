<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GalleryAlbumStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGalleryAlbumRequest;
use App\Http\Requests\Admin\UpdateGalleryAlbumRequest;
use App\Models\GalleryAlbum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GalleryAlbumController extends Controller
{
    public function index(Request $request): View
    {
        $query = GalleryAlbum::withCount('photos');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $filterStatus = $request->input('status');
        if (in_array($filterStatus, [GalleryAlbumStatus::Draft->value, GalleryAlbumStatus::Published->value])) {
            $query->where('status', $filterStatus);
        }

        if ($request->filled('is_featured')) {
            $isFeatured = filter_var($request->input('is_featured'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isFeatured !== null) {
                $query->where('is_featured', $isFeatured);
            }
        }

        $albums = $query->orderBy('sort_order')->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        return view('admin.gallery-albums.index', compact('albums'));
    }

    public function create(): View
    {
        return view('admin.gallery-albums.create');
    }

    public function store(StoreGalleryAlbumRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug']);

        if ($data['status'] === GalleryAlbumStatus::Published->value) {
            $data['published_at'] = now();
        }

        GalleryAlbum::create($data);

        return redirect()->route('admin.gallery-albums.index')
            ->with('success', 'Album galeri berhasil dibuat.');
    }

    public function edit(GalleryAlbum $galleryAlbum): View
    {
        $galleryAlbum->loadCount('photos');

        return view('admin.gallery-albums.edit', ['album' => $galleryAlbum]);
    }

    public function update(UpdateGalleryAlbumRequest $request, GalleryAlbum $galleryAlbum): RedirectResponse
    {
        $data = $request->validated();

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug'], $galleryAlbum->id);

        $originalStatus = $galleryAlbum->status?->value;
        $newStatus = $data['status'];

        if ($originalStatus !== GalleryAlbumStatus::Published->value && $newStatus === GalleryAlbumStatus::Published->value) {
            $data['published_at'] = now();
        } elseif ($originalStatus === GalleryAlbumStatus::Published->value && $newStatus !== GalleryAlbumStatus::Published->value) {
            $data['published_at'] = null;
        } else {
            unset($data['published_at']);
        }

        $galleryAlbum->update($data);

        return redirect()->route('admin.gallery-albums.index')
            ->with('success', 'Album galeri berhasil diperbarui.');
    }

    public function destroy(GalleryAlbum $galleryAlbum): RedirectResponse
    {
        if ($galleryAlbum->photos()->count() > 0) {
            return redirect()->route('admin.gallery-albums.index')
                ->with('error', 'Album tidak dapat dihapus karena masih memiliki foto. Hapus semua foto terlebih dahulu.');
        }

        $galleryAlbum->delete();

        return redirect()->route('admin.gallery-albums.index')
            ->with('success', 'Album galeri berhasil dihapus.');
    }

    private function ensureUniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $original = $slug;
        $counter = 1;

        while ($this->slugExists($slug, $ignoreId)) {
            $slug = $original.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        $query = GalleryAlbum::where('slug', $slug);
        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
