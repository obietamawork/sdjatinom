<?php

namespace App\Services\Downloads;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DownloadFileService
{
    /**
     * Store a new download file and return file metadata.
     *
     * @return array{file_disk: string, file_path: string, original_name: string, mime_type: string, extension: string, file_size: int}
     */
    public function store(UploadedFile $file): array
    {
        $disk = config('downloads.disk', 'downloads');
        $extension = strtolower($file->getClientOriginalExtension());
        $originalName = $file->getClientOriginalName();
        $randomName = Str::random(40).'.'.$extension;
        $path = $file->storeAs('', $randomName, $disk);

        if ($path === false) {
            throw new \RuntimeException('Gagal menyimpan file unduhan.');
        }

        return [
            'file_disk' => $disk,
            'file_path' => $path,
            'original_name' => $originalName,
            'mime_type' => $file->getMimeType(),
            'extension' => $extension,
            'file_size' => $file->getSize(),
        ];
    }

    /**
     * Replace an existing download file.
     *
     * @param  array{file_disk: string, file_path: string, original_name: string, mime_type: string, extension: string, file_size: int}  $newMetadata
     */
    public function replace(array $newMetadata, string $oldDisk, string $oldPath): void
    {
        // Delete the old file after successful new file storage
        $this->delete($oldDisk, $oldPath);
    }

    /**
     * Delete a download file from storage.
     */
    public function delete(string $disk, string $path): bool
    {
        if (Storage::disk($disk)->exists($path)) {
            return Storage::disk($disk)->delete($path);
        }

        return false;
    }

    /**
     * Check if a file exists on the given disk.
     */
    public function exists(string $disk, string $path): bool
    {
        return Storage::disk($disk)->exists($path);
    }

    /**
     * Get the full path for serving a file.
     */
    public function path(string $disk, string $path): string
    {
        return Storage::disk($disk)->path($path);
    }
}
