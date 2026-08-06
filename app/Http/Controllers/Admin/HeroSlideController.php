<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ImageProcessingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreHeroSlideRequest;
use App\Http\Requests\Admin\UpdateHeroSlideRequest;
use App\Models\HeroSlide;
use App\Services\Media\ImageOptimizationService;
use App\Services\Media\OptimizedImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class HeroSlideController extends Controller
{
    private ImageOptimizationService $imageService;

    public function __construct()
    {
        $this->imageService = new ImageOptimizationService('hero');
    }

    public function index(Request $request): View
    {
        $query = HeroSlide::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('subtitle', 'like', "%{$search}%");
            });
        }

        if ($request->filled('is_active')) {
            $isActive = filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        $slides = $query->ordered()->paginate(15)->withQueryString();

        return view('admin.hero-slides.index', compact('slides'));
    }

    public function create(): View
    {
        return view('admin.hero-slides.create', ['slide' => null]);
    }

    public function store(StoreHeroSlideRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $optimized = null;

        try {
            $optimized = $this->imageService->process($request->file('image'), 'hero-slides');
            $filename = basename($optimized->path);
            $this->imageService->generateVariants($optimized->path, $filename, 'hero-slides');

            unset($data['image']);

            HeroSlide::create(array_merge($data, [
                'image_disk' => $optimized->disk,
                'image_path' => $optimized->path,
                'thumbnail_path' => $optimized->thumbnailPath,
                'image_width' => $optimized->width,
                'image_height' => $optimized->height,
                'image_file_size' => $optimized->fileSize,
            ]));
        } catch (ImageProcessingException $e) {
            $this->cleanupOptimizedImage($optimized);

            return redirect()->back()->withInput()
                ->with('error', $e->getMessage());
        } catch (Throwable $e) {
            $this->cleanupOptimizedImage($optimized);
            Log::error('Hero slide creation failed: '.$e->getMessage());

            return redirect()->back()->withInput()
                ->with('error', 'Slide carousel belum dapat disimpan. Periksa gambar dan coba kembali.');
        }

        return redirect()->route('admin.hero-slides.index')
            ->with('success', 'Slide carousel berhasil ditambahkan.');
    }

    public function edit(HeroSlide $heroSlide): View
    {
        return view('admin.hero-slides.edit', ['slide' => $heroSlide]);
    }

    public function update(UpdateHeroSlideRequest $request, HeroSlide $heroSlide): RedirectResponse
    {
        $data = $request->validated();
        $newOptimized = null;
        $oldPath = $heroSlide->image_path;

        if ($request->hasFile('image')) {
            try {
                $newOptimized = $this->imageService->process($request->file('image'), 'hero-slides');

                $filename = basename($newOptimized->path);
                $this->imageService->generateVariants($newOptimized->path, $filename, 'hero-slides');

                $data['image_disk'] = $newOptimized->disk;
                $data['image_path'] = $newOptimized->path;
                $data['thumbnail_path'] = $newOptimized->thumbnailPath;
                $data['image_width'] = $newOptimized->width;
                $data['image_height'] = $newOptimized->height;
                $data['image_file_size'] = $newOptimized->fileSize;
            } catch (ImageProcessingException $e) {
                $this->cleanupOptimizedImage($newOptimized);

                return redirect()->back()->withInput()
                    ->with('error', $e->getMessage());
            } catch (Throwable $e) {
                $this->cleanupOptimizedImage($newOptimized);
                Log::error('Hero slide image replacement failed: '.$e->getMessage());

                return redirect()->back()->withInput()
                    ->with('error', 'Gambar carousel belum dapat diproses. Periksa file dan coba kembali.');
            }
        }

        unset($data['image']);

        try {
            $heroSlide->update($data);

            if ($newOptimized !== null) {
                $this->imageService->deleteAllVariants($oldPath, 'hero-slides');
                $this->imageService->delete($oldPath);
            }
        } catch (Throwable $e) {
            $this->cleanupOptimizedImage($newOptimized);
            Log::error('Hero slide update failed: '.$e->getMessage());

            return redirect()->back()->withInput()
                ->with('error', 'Slide carousel belum dapat diperbarui. Silakan coba kembali.');
        }

        return redirect()->route('admin.hero-slides.index')
            ->with('success', 'Slide carousel berhasil diperbarui.');
    }

    public function destroy(HeroSlide $heroSlide): RedirectResponse
    {
        $path = $heroSlide->image_path;

        $heroSlide->delete();

        try {
            $this->imageService->deleteAllVariants($path, 'hero-slides');
            $this->imageService->delete($path);
        } catch (Throwable $e) {
            Log::warning('Failed to delete hero slide files: '.$e->getMessage());
        }

        return redirect()->route('admin.hero-slides.index')
            ->with('success', 'Slide carousel berhasil dihapus.');
    }

    private function cleanupOptimizedImage(?OptimizedImage $optimized): void
    {
        if ($optimized === null) {
            return;
        }

        try {
            $this->imageService->deleteAllVariants($optimized->path, 'hero-slides');
            $this->imageService->delete($optimized->path);
        } catch (Throwable $e) {
            Log::warning('Failed to cleanup hero slide files: '.$e->getMessage());
        }
    }
}
