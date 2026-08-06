<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GalleryVideoStatus;
use App\Exceptions\ImageProcessingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGalleryVideoRequest;
use App\Http\Requests\Admin\UpdateGalleryVideoRequest;
use App\Models\GalleryVideo;
use App\Services\Media\YouTubeUrlParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GalleryVideoController extends Controller
{
    private YouTubeUrlParser $parser;

    public function __construct()
    {
        $this->parser = new YouTubeUrlParser;
    }

    public function index(Request $request): View
    {
        $query = GalleryVideo::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('youtube_id', 'like', "%{$search}%");
            });
        }

        $filterStatus = $request->input('status');
        if (in_array($filterStatus, [GalleryVideoStatus::Draft->value, GalleryVideoStatus::Published->value])) {
            $query->where('status', $filterStatus);
        }

        if ($request->filled('is_featured')) {
            $isFeatured = filter_var($request->input('is_featured'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isFeatured !== null) {
                $query->where('is_featured', $isFeatured);
            }
        }

        $videos = $query->orderBy('sort_order')->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        return view('admin.gallery-videos.index', compact('videos'));
    }

    public function create(): View
    {
        return view('admin.gallery-videos.create');
    }

    public function store(StoreGalleryVideoRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $parsed = $this->parser->parse($data['youtube_url']);
        } catch (ImageProcessingException $e) {
            return redirect()->back()->withInput()
                ->with('error', $e->getMessage());
        }

        $data['youtube_id'] = $parsed['video_id'];
        $data['youtube_url'] = $parsed['canonical_url'];

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug']);

        if ($data['status'] === GalleryVideoStatus::Published->value) {
            $data['published_at'] = now();
        }

        GalleryVideo::create($data);

        return redirect()->route('admin.gallery-videos.index')
            ->with('success', 'Video galeri berhasil ditambahkan.');
    }

    public function edit(GalleryVideo $galleryVideo): View
    {
        return view('admin.gallery-videos.edit', ['video' => $galleryVideo]);
    }

    public function update(UpdateGalleryVideoRequest $request, GalleryVideo $galleryVideo): RedirectResponse
    {
        $data = $request->validated();

        try {
            $parsed = $this->parser->parse($data['youtube_url']);
        } catch (ImageProcessingException $e) {
            return redirect()->back()->withInput()
                ->with('error', $e->getMessage());
        }

        $data['youtube_id'] = $parsed['video_id'];
        $data['youtube_url'] = $parsed['canonical_url'];

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug'], $galleryVideo->id);

        $originalStatus = $galleryVideo->status?->value;
        $newStatus = $data['status'];

        if ($originalStatus !== GalleryVideoStatus::Published->value && $newStatus === GalleryVideoStatus::Published->value) {
            $data['published_at'] = now();
        } elseif ($originalStatus === GalleryVideoStatus::Published->value && $newStatus !== GalleryVideoStatus::Published->value) {
            $data['published_at'] = null;
        } else {
            unset($data['published_at']);
        }

        $galleryVideo->update($data);

        return redirect()->route('admin.gallery-videos.index')
            ->with('success', 'Video galeri berhasil diperbarui.');
    }

    public function destroy(GalleryVideo $galleryVideo): RedirectResponse
    {
        $galleryVideo->delete();

        return redirect()->route('admin.gallery-videos.index')
            ->with('success', 'Video galeri berhasil dihapus.');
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
        $query = GalleryVideo::where('slug', $slug);
        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
