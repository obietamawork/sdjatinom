<?php

namespace App\Models;

use App\Enums\GalleryVideoStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GalleryVideo extends Model
{
    /** @use HasFactory<HasFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'youtube_id',
        'youtube_url',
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
            'status' => GalleryVideoStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', GalleryVideoStatus::Published)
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
        return $this->status === GalleryVideoStatus::Published
            && $this->published_at !== null
            && $this->published_at->isPast();
    }
}
