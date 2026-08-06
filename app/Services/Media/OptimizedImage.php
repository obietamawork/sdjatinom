<?php

namespace App\Services\Media;

use Illuminate\Support\Facades\Storage;

class OptimizedImage
{
    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly string $filename,
        public readonly string $mimeType,
        public readonly string $extension,
        public readonly int $width,
        public readonly int $height,
        public readonly int $fileSize,
        public readonly ?string $thumbnailPath = null,
        public readonly ?string $thumbnailFilename = null,
        public readonly ?int $thumbnailWidth = null,
        public readonly ?int $thumbnailHeight = null,
        public readonly ?int $thumbnailFileSize = null,
    ) {}

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    public function thumbnailUrl(): ?string
    {
        if ($this->thumbnailPath === null) {
            return null;
        }

        return Storage::disk($this->disk)->url($this->thumbnailPath);
    }

    public function toArray(): array
    {
        return [
            'disk' => $this->disk,
            'path' => $this->path,
            'filename' => $this->filename,
            'mime_type' => $this->mimeType,
            'extension' => $this->extension,
            'width' => $this->width,
            'height' => $this->height,
            'file_size' => $this->fileSize,
            'thumbnail_path' => $this->thumbnailPath,
            'thumbnail_filename' => $this->thumbnailFilename,
            'thumbnail_width' => $this->thumbnailWidth,
            'thumbnail_height' => $this->thumbnailHeight,
            'thumbnail_file_size' => $this->thumbnailFileSize,
        ];
    }
}
