<?php

namespace App\Models;

use App\Enums\DownloadCategory;
use App\Enums\DownloadStatus;
use Database\Factories\DownloadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Number;

class Download extends Model
{
    /** @use HasFactory<DownloadFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'author_id',
        'title',
        'slug',
        'category',
        'description',
        'file_disk',
        'file_path',
        'original_name',
        'mime_type',
        'extension',
        'file_size',
        'status',
        'published_at',
        'sort_order',
        'download_count',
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
            'category' => DownloadCategory::class,
            'status' => DownloadStatus::class,
            'published_at' => 'datetime',
            'file_size' => 'integer',
            'sort_order' => 'integer',
            'download_count' => 'integer',
        ];
    }

    /**
     * Get the author that owns the download.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Scope a query to only include published downloads.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', DownloadStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Scope a query to only include publicly visible downloads.
     *
     * A download is publicly visible when:
     * - status = published
     * - published_at is not null and <= now()
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->published();
    }

    /**
     * Scope a query with the default public ordering.
     *
     * Ordering: sort_order ASC, published_at DESC, title ASC, id DESC.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')
            ->orderBy('published_at', 'desc')
            ->orderBy('title')
            ->orderBy('id', 'desc');
    }

    /**
     * Determine whether the download is publicly visible.
     */
    public function isPubliclyVisible(): bool
    {
        if ($this->status !== DownloadStatus::Published) {
            return false;
        }

        if ($this->published_at === null || $this->published_at->isFuture()) {
            return false;
        }

        return true;
    }

    /**
     * Get the human-readable file size.
     */
    public function formattedSize(): string
    {
        return Number::fileSize($this->file_size, 1);
    }
}
