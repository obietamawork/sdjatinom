<?php

namespace App\Models;

use App\Enums\GalleryAlbumStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GalleryAlbum extends Model
{
    /** @use HasFactory<HasFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'status',
        'published_at',
        'is_featured',
        'sort_order',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'status' => GalleryAlbumStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(GalleryPhoto::class, 'gallery_album_id');
    }

    /**
     * Alias for nested route binding with scopeBindings.
     */
    public function galleryPhotos(): HasMany
    {
        return $this->photos();
    }

    public function coverPhoto(): ?GalleryPhoto
    {
        return $this->photos()->where('is_cover', true)->first()
            ?? $this->photos()->where('is_public', true)->orderBy('sort_order')->first();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', GalleryAlbumStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $this->scopePublished($query);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('is_featured', 'desc')
            ->orderBy('sort_order')
            ->orderBy('created_at', 'desc');
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === GalleryAlbumStatus::Published
            && $this->published_at !== null
            && $this->published_at->isPast();
    }

    public function photosCount(): int
    {
        return $this->photos()->count();
    }
}
