<?php

namespace App\Models;

use App\Enums\PostStatus;
use App\Models\Concerns\HasContentImage;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasContentImage;

    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'author_id',
        'title',
        'slug',
        'image_disk',
        'image_path',
        'thumbnail_path',
        'image_alt_text',
        'image_width',
        'image_height',
        'image_file_size',
        'excerpt',
        'content',
        'status',
        'published_at',
        'is_featured',
    ];

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            ...$this->contentImageCasts(),
        ];
    }

    /**
     * Get the category that owns the post.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the author that owns the post.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Scope a query to only include published posts.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PostStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Scope a query to only include featured posts.
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope a query to order by latest published.
     */
    public function scopeLatestPublished(Builder $query): Builder
    {
        return $query->orderBy('published_at', 'desc')
            ->orderBy('id', 'desc');
    }

    /**
     * Determine whether the post is publicly visible.
     */
    public function isPubliclyVisible(): bool
    {
        return $this->status === PostStatus::Published
            && $this->published_at !== null
            && $this->published_at <= now()
            && $this->category !== null
            && $this->category->is_active;
    }
}
