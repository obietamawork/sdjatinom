<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

trait HasContentImage
{
    /**
     * @return list<string>
     */
    protected function contentImageFillable(): array
    {
        return [
            'image_disk',
            'image_path',
            'thumbnail_path',
            'image_alt_text',
            'image_width',
            'image_height',
            'image_file_size',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function contentImageCasts(): array
    {
        return [
            'image_width' => 'integer',
            'image_height' => 'integer',
            'image_file_size' => 'integer',
        ];
    }

    public function hasImage(): bool
    {
        return filled($this->image_disk) && filled($this->image_path);
    }

    public function imageUrl(): ?string
    {
        if (! $this->hasImage()) {
            return null;
        }

        return Storage::disk($this->image_disk)->url($this->image_path);
    }

    public function thumbnailUrl(): ?string
    {
        if (! $this->hasImage()) {
            return null;
        }

        return Storage::disk($this->image_disk)->url($this->thumbnail_path ?: $this->image_path);
    }

    public function imageAltText(?string $fallback = null): string
    {
        return $this->image_alt_text ?: ($fallback ?: (string) ($this->title ?? $this->name ?? 'Gambar konten sekolah'));
    }
}
