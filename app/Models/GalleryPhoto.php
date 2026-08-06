<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class GalleryPhoto extends Model
{
    /** @use HasFactory<HasFactory> */
    use HasFactory;

    protected $fillable = [
        'gallery_album_id',
        'title',
        'alt_text',
        'caption',
        'image_disk',
        'image_path',
        'thumbnail_path',
        'width',
        'height',
        'file_size',
        'is_cover',
        'is_public',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'file_size' => 'integer',
            'is_cover' => 'boolean',
            'is_public' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'gallery_album_id');
    }

    public function imageUrl(): string
    {
        return Storage::disk($this->image_disk)->url($this->image_path);
    }

    public function thumbnailUrl(): string
    {
        return Storage::disk($this->image_disk)->url($this->thumbnail_path);
    }

    /**
     * Get the full path to the main image file.
     * Used by responsive-image component.
     */
    public function getPathAttribute(): ?string
    {
        return $this->image_path;
    }

    /**
     * Get the filename component from the image path.
     */
    public function getFilenameAttribute(): string
    {
        return basename($this->image_path);
    }

    /**
     * Get the storage disk name.
     */
    public function getDiskAttribute(): string
    {
        return $this->image_disk;
    }

    /**
     * Check if this photo is large enough for hero slides.
     */
    public function getIsHeroEligibleAttribute(): bool
    {
        $minW = config('media.hero_minimum_width', 1200);
        $minH = config('media.hero_minimum_height', 675);

        return $this->width >= $minW && $this->height >= $minH;
    }
}
