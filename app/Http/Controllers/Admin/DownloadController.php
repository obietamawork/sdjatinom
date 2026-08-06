<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DownloadCategory;
use App\Enums\DownloadStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDownloadRequest;
use App\Http\Requests\Admin\UpdateDownloadRequest;
use App\Models\Download;
use App\Services\Downloads\DownloadFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DownloadController extends Controller
{
    /**
     * Display a listing of the downloads.
     */
    public function index(Request $request): View
    {
        $query = Download::with('author');

        // Search by title, slug, or original filename
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('original_name', 'like', "%{$search}%");
            });
        }

        // Filter by category
        $filterCategory = $request->input('category');
        if ($filterCategory && in_array($filterCategory, array_map(fn ($case) => $case->value, DownloadCategory::cases()))) {
            $query->where('category', $filterCategory);
        }

        // Filter by status
        $filterStatus = $request->input('status');
        if (in_array($filterStatus, [DownloadStatus::Draft->value, DownloadStatus::Published->value])) {
            $query->where('status', $filterStatus);
        }

        $downloads = $query->latest('updated_at')->paginate(15)->withQueryString();

        return view('admin.downloads.index', compact('downloads'));
    }

    /**
     * Show the form for creating a new download.
     */
    public function create(): View
    {
        return view('admin.downloads.create');
    }

    /**
     * Store a newly created download in storage.
     */
    public function store(StoreDownloadRequest $request, DownloadFileService $fileService): RedirectResponse
    {
        $data = $request->validated();

        // Set author
        $data['author_id'] = $request->user()->id;

        // Auto-generate slug if empty
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug']);

        // Handle file
        try {
            $fileMetadata = $fileService->store($request->file('file'));
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan file: '.$e->getMessage());
        }

        $data = array_merge($data, $fileMetadata);

        // Handle publication logic
        if ($data['status'] === DownloadStatus::Published->value) {
            $data['published_at'] = now();
        } else {
            $data['published_at'] = null;
        }

        Download::create($data);

        return redirect()->route('admin.downloads.index')
            ->with('success', 'Unduhan berhasil dibuat.');
    }

    /**
     * Show the form for editing the specified download.
     */
    public function edit(Download $download): View
    {
        return view('admin.downloads.edit', compact('download'));
    }

    /**
     * Update the specified download in storage.
     */
    public function update(UpdateDownloadRequest $request, Download $download, DownloadFileService $fileService): RedirectResponse
    {
        $data = $request->validated();

        // Do not change author
        unset($data['author_id']);

        // Auto-generate slug if empty
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug'], $download->id);

        // Handle file replacement
        if ($request->hasFile('file')) {
            try {
                $fileMetadata = $fileService->store($request->file('file'));
            } catch (\Exception $e) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Gagal menyimpan file: '.$e->getMessage());
            }

            // Keep old file info for cleanup after successful update
            $oldDisk = $download->file_disk;
            $oldPath = $download->file_path;

            $data = array_merge($data, $fileMetadata);
        } else {
            $oldDisk = null;
            $oldPath = null;
        }

        // Handle publication logic
        if ($data['status'] === DownloadStatus::Published->value) {
            if ($download->status === DownloadStatus::Draft || $download->published_at === null) {
                $data['published_at'] = now();
            }
            // Otherwise keep existing published_at
        } else {
            $data['published_at'] = null;
        }

        // Do not reset download_count
        unset($data['download_count']);

        $download->update($data);

        // Clean up old file after successful update
        if ($oldDisk !== null && $oldPath !== null) {
            $fileService->delete($oldDisk, $oldPath);
        }

        return redirect()->route('admin.downloads.index')
            ->with('success', 'Unduhan berhasil diperbarui.');
    }

    /**
     * Remove the specified download from storage.
     */
    public function destroy(Download $download, DownloadFileService $fileService): RedirectResponse
    {
        $disk = $download->file_disk;
        $path = $download->file_path;

        $download->delete();

        // Clean up file after successful deletion
        $fileService->delete($disk, $path);

        return redirect()->route('admin.downloads.index')
            ->with('success', 'Unduhan berhasil dihapus.');
    }

    /**
     * Ensure the slug is unique by appending a suffix if needed.
     */
    protected function ensureUniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $original = $slug;
        $counter = 1;

        while ($this->slugExists($slug, $ignoreId)) {
            $slug = $original.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if a slug exists in the database, optionally ignoring a record.
     */
    protected function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        $query = Download::where('slug', $slug);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
