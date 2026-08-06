<?php

namespace App\Models;

use App\Enums\AgendaStatus;
use App\Models\Concerns\HasContentImage;
use Database\Factories\AgendaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Agenda extends Model
{
    /** @use HasFactory<AgendaFactory> */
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
        'description',
        'location',
        'status',
        'published_at',
        'starts_at',
        'ends_at',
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
            'status' => AgendaStatus::class,
            'published_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_featured' => 'boolean',
            ...$this->contentImageCasts(),
        ];
    }

    /**
     * Get the author that owns the agenda.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Scope a query to only include published agendas.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', AgendaStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Scope a query to only include upcoming agendas (starts in the future).
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>', now());
    }

    /**
     * Scope a query to only include ongoing agendas (currently happening).
     */
    public function scopeOngoing(Builder $query): Builder
    {
        return $query->where('starts_at', '<=', now())
            ->where(function (Builder $q) {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            });
    }

    /**
     * Scope a query to only include past agendas (already finished).
     */
    public function scopePast(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('ends_at', '<', now())
                ->orWhere(function (Builder $q2) {
                    $q2->whereNull('ends_at')
                        ->where('starts_at', '<=', now());
                });
        });
    }

    /**
     * Scope a query to only include featured agendas.
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope a query to order by upcoming start time (ASC).
     */
    public function scopeUpcomingOrdered(Builder $query): Builder
    {
        return $query->orderBy('starts_at', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * Scope a query to order by past start time (DESC).
     */
    public function scopePastOrdered(Builder $query): Builder
    {
        return $query->orderBy('starts_at', 'desc')
            ->orderBy('id', 'desc');
    }

    /**
     * Determine whether the agenda is publicly visible.
     */
    public function isPubliclyVisible(): bool
    {
        if ($this->status !== AgendaStatus::Published) {
            return false;
        }

        if ($this->published_at === null || $this->published_at->isFuture()) {
            return false;
        }

        return true;
    }

    /**
     * Get the time status label.
     *
     * Returns: Akan Datang, Sedang Berlangsung, or Selesai.
     */
    public function timeStatus(): string
    {
        $now = now();

        if ($this->ends_at !== null) {
            if ($this->ends_at->isPast()) {
                return 'Selesai';
            }

            if ($this->starts_at <= $now && $this->ends_at >= $now) {
                return 'Sedang Berlangsung';
            }
        } else {
            // No ends_at: after starts_at passes, it's considered Selesai
            if ($this->starts_at <= $now) {
                return 'Selesai';
            }
        }

        if ($this->starts_at > $now) {
            return 'Akan Datang';
        }

        return 'Akan Datang';
    }

    /**
     * Get the CSS badge class for the time status.
     */
    public function timeStatusBadgeClass(): string
    {
        return match ($this->timeStatus()) {
            'Akan Datang' => 'bg-info',
            'Sedang Berlangsung' => 'bg-success',
            'Selesai' => 'bg-secondary',
            default => 'bg-secondary',
        };
    }
}
