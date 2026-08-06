<?php

namespace App\Http\Controllers;

use App\Enums\DownloadCategory;
use App\Models\Download;
use App\Services\Downloads\DownloadFileService;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublicDownloadController extends Controller
{
    /**
     * Display a listing of publicly visible downloads.
     */
    public function index(Request $request)
    {
        $query = Download::publiclyVisible()->ordered();

        // Filter by category
        $category = $request->input('category');
        if ($category && in_array($category, array_map(fn ($case) => $case->value, DownloadCategory::cases()))) {
            $query->where('category', $category);
        }

        $downloads = $query->paginate(12)->withQueryString();

        return view('downloads.index', compact('downloads'));
    }

    /**
     * Display the specified download.
     */
    public function show(Download $download)
    {
        if (! $download->isPubliclyVisible()) {
            throw new NotFoundHttpException;
        }

        return view('downloads.show', compact('download'));
    }

    /**
     * Download the specified file.
     */
    public function file(Download $download, DownloadFileService $fileService)
    {
        if (! $download->isPubliclyVisible()) {
            throw new NotFoundHttpException;
        }

        $disk = $download->file_disk;
        $path = $download->file_path;

        if (! $fileService->exists($disk, $path)) {
            throw new NotFoundHttpException('File tidak ditemukan.');
        }

        // Increment download count atomically
        $download->increment('download_count');

        $safeFilename = str_replace(['"', "'", '\\', '/', "\0"], '', $download->original_name);
        $mimeType = $download->mime_type;

        return response()->file(
            $fileService->path($disk, $path),
            [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'attachment; filename="'.$safeFilename.'"',
            ]
        );
    }
}
