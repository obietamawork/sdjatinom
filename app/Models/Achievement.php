<?php

namespace App\Models;

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Enums\AchievementRecipientType;
use App\Enums\AchievementStatus;
use App\Models\Concerns\HasContentImage;
use Database\Factories\AchievementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Achievement extends Model
{
    /** @use HasFactory<AchievementFactory> */
    use HasContentImage;

    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'image_disk',
        'image_path',
        'thumbnail_path',
        'image_alt_text',
        'image_width',
        'image_height',
        'image_file_size',
        'category',
        'level',
        'recipient_type',
        'recipient_name',
        'show_recipient_name',
        'organizer',
        'achievement_date',
        'summary',
        'description',
        'status',
        'published_at',
        'is_featured',
        'is_public',
        'sort_order',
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
            'category' => AchievementCategory::class,
            'level' => AchievementLevel::class,
            'recipient_type' => AchievementRecipientType::class,
            'status' => AchievementStatus::class,
            'achievement_date' => 'date',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_public' => 'boolean',
            'sort_order' => 'integer',
            ...$this->contentImageCasts(),
        ];
    }

    /**
     * Scope a query to only include published achievements.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', AchievementStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Scope a query to only include publicly visible achievements.
     *
     * An achievement is publicly visible when:
     * - status = published
     * - published_at is not null and <= now()
     * - is_public = true
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->published()
            ->where('is_public', true);
    }

    /**
     * Scope a query to only include featured achievements.
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope a query with the default public ordering.
     *
     * Ordering: is_featured DESC, achievement_date DESC, sort_order ASC, id DESC.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('is_featured', 'desc')
            ->orderBy('achievement_date', 'desc')
            ->orderBy('sort_order')
            ->orderBy('id', 'desc');
    }

    /**
     * Determine whether the achievement is publicly visible.
     */
    public function isPubliclyVisible(): bool
    {
        if ($this->status !== AchievementStatus::Published) {
            return false;
        }

        if ($this->published_at === null || $this->published_at->isFuture()) {
            return false;
        }

        if (! $this->is_public) {
            return false;
        }

        return true;
    }

    /**
     * Get the recipient name for public display.
     *
     * Returns the recipient name only if show_recipient_name is true.
     * Returns null otherwise.
     */
    public function publicRecipientName(): ?string
    {
        if (! $this->show_recipient_name) {
            return null;
        }

        return $this->recipient_name;
    }
}
