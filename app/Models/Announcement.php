<?php

namespace App\Models;

use App\Enums\AnnouncementStatus;
use App\Models\Concerns\HasContentImage;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasContentImage;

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
        'image_disk',
        'image_path',
        'thumbnail_path',
        'image_alt_text',
        'image_width',
        'image_height',
        'image_file_size',
        'summary',
        'content',
        'status',
        'published_at',
        'starts_at',
        'ends_at',
        'is_pinned',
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
            'status' => AnnouncementStatus::class,
            'published_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_pinned' => 'boolean',
            ...$this->contentImageCasts(),
        ];
    }

    /**
     * Get the author that owns the announcement.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Scope a query to only include published announcements.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', AnnouncementStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Scope a query to only include announcements currently visible to the public.
     *
     * An announcement is visible when:
     * - status = published
     * - published_at is not null and <= now()
     * - starts_at is null or <= now()
     * - ends_at is null or >= now()
     */
    public function scopeCurrentlyVisible(Builder $query): Builder
    {
        return $query->published()
            ->where(function (Builder $q) {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $q) {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            });
    }

    /**
     * Scope a query to order pinned announcements first.
     */
    public function scopePinned(Builder $query): Builder
    {
        return $query->where('is_pinned', true);
    }

    /**
     * Scope a query with the default public ordering.
     *
     * Ordering: is_pinned DESC, starts_at DESC (nulls last), published_at DESC, id DESC.
     */
    public function scopePublicOrdered(Builder $query): Builder
    {
        return $query->orderBy('is_pinned', 'desc')
            ->orderByRaw('CASE WHEN starts_at IS NULL THEN 1 ELSE 0 END, starts_at DESC')
            ->orderBy('published_at', 'desc')
            ->orderBy('id', 'desc');
    }

    /**
     * Determine whether the announcement is publicly visible.
     */
    public function isPubliclyVisible(): bool
    {
        if ($this->status !== AnnouncementStatus::Published) {
            return false;
        }

        if ($this->published_at === null || $this->published_at->isFuture()) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Get the display status label for the admin panel.
     *
     * Returns: Draft, Terjadwal, Aktif, or Berakhir.
     */
    public function displayStatus(): string
    {
        if ($this->status === AnnouncementStatus::Draft) {
            return 'Draf';
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return 'Terjadwal';
        }

        if ($this->ends_at !== null && $this->ends_at->isPast()) {
            return 'Berakhir';
        }

        return 'Aktif';
    }
}
