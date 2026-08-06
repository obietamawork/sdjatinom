<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ImageProcessingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGalleryPhotoRequest;
use App\Http\Requests\Admin\UpdateGalleryPhotoRequest;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Services\Media\ImageOptimizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class GalleryPhotoController extends Controller
{
    private ImageOptimizationService $imageService;

    public function __construct()
    {
        $this->imageService = new ImageOptimizationService('gallery');
    }

    public function index(Request $request, GalleryAlbum $galleryAlbum): View
    {
        $query = $galleryAlbum->photos();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('alt_text', 'like', "%{$search}%");
            });
        }

        if ($request->filled('is_public')) {
            $isPublic = filter_var($request->input('is_public'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isPublic !== null) {
                $query->where('is_public', $isPublic);
            }
        }

        $photos = $query->orderBy('sort_order')->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        return view('admin.gallery-photos.index', compact('galleryAlbum', 'photos'));
    }

    public function create(GalleryAlbum $galleryAlbum): View
    {
        return view('admin.gallery-photos.create', compact('galleryAlbum'));
    }

    public function store(StoreGalleryPhotoRequest $request, GalleryAlbum $galleryAlbum): RedirectResponse
    {
        $data = $request->validated();

        try {
            $optimized = $this->imageService->process($request->file('image'), 'gallery/photos');

            $photoData = array_merge($data, [
                'gallery_album_id' => $galleryAlbum->id,
                'image_disk' => $optimized->disk,
                'image_path' => $optimized->path,
                'thumbnail_path' => $optimized->thumbnailPath,
                'width' => $optimized->width,
                'height' => $optimized->height,
                'file_size' => $optimized->fileSize,
            ]);

            DB::transaction(function () use ($photoData, $galleryAlbum, $optimized) {
                if ($photoData['is_cover'] ?? false) {
                    $galleryAlbum->photos()->where('is_cover', true)->update(['is_cover' => false]);
                }
                $photo = GalleryPhoto::create($photoData);

                // Generate media variants after create
                $filename = basename($optimized->path);
                try {
                    $this->imageService->generateVariants($optimized->path, $filename, 'gallery/photos');
                } catch (\Throwable $e) {
                    Log::warning('Variant generation on store failed: '.$e->getMessage());
                }
            });

            return redirect()->route('admin.gallery-albums.photos.index', $galleryAlbum)
                ->with('success', 'Foto berhasil ditambahkan.');
        } catch (ImageProcessingException $e) {
            return redirect()->back()->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function edit(GalleryAlbum $galleryAlbum, GalleryPhoto $galleryPhoto): View
    {
        if ($galleryPhoto->gallery_album_id !== $galleryAlbum->id) {
            abort(404);
        }

        return view('admin.gallery-photos.edit', compact('galleryAlbum', 'galleryPhoto'));
    }

    public function update(UpdateGalleryPhotoRequest $request, GalleryAlbum $galleryAlbum, GalleryPhoto $galleryPhoto): RedirectResponse
    {
        if ($galleryPhoto->gallery_album_id !== $galleryAlbum->id) {
            abort(404);
        }

        $data = $request->validated();

        if ($request->hasFile('image')) {
            try {
                $optimized = $this->imageService->replace(
                    $galleryPhoto->image_path,
                    $request->file('image'),
                    'gallery/photos'
                );

                $data['image_disk'] = $optimized->disk;
                $data['image_path'] = $optimized->path;
                $data['thumbnail_path'] = $optimized->thumbnailPath;
                $data['width'] = $optimized->width;
                $data['height'] = $optimized->height;
                $data['file_size'] = $optimized->fileSize;

                // Regenerate variants for the new file
                try {
                    $filename = basename($optimized->path);
                    $this->imageService->generateVariants($optimized->path, $filename, 'gallery/photos');
                } catch (\Throwable $e) {
                    Log::warning('Variant generation on update failed: '.$e->getMessage());
                }
            } catch (ImageProcessingException $e) {
                return redirect()->back()->withInput()
                    ->with('error', $e->getMessage());
            }
        } else {
            unset($data['image']);
        }

        DB::transaction(function () use ($data, $galleryPhoto, $galleryAlbum) {
            if ($data['is_cover'] ?? false) {
                $galleryAlbum->photos()->where('is_cover', true)->where('id', '!=', $galleryPhoto->id)->update(['is_cover' => false]);
            }
            $galleryPhoto->update($data);
        });

        return redirect()->route('admin.gallery-albums.photos.index', $galleryAlbum)
            ->with('success', 'Foto berhasil diperbarui.');
    }

    public function destroy(GalleryAlbum $galleryAlbum, GalleryPhoto $galleryPhoto): RedirectResponse
    {
        if ($galleryPhoto->gallery_album_id !== $galleryAlbum->id) {
            abort(404);
        }

        $path = $galleryPhoto->image_path;

        $galleryPhoto->delete();

        try {
            // Delete main image, thumbnail, and all variants
            $this->imageService->deleteAllVariants($path, 'gallery/photos');
            $this->imageService->delete($path);
        } catch (\Throwable $e) {
            Log::warning('Failed to delete photo files: '.$e->getMessage());
        }

        return redirect()->route('admin.gallery-albums.photos.index', $galleryAlbum)
            ->with('success', 'Foto berhasil dihapus.');
    }
}
