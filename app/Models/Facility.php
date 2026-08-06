<?php

namespace App\Models;

use App\Enums\FacilityCondition;
use App\Enums\FacilityType;
use App\Models\Concerns\HasContentImage;
use Database\Factories\FacilityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Facility extends Model
{
    /** @use HasFactory<FacilityFactory> */
    use HasContentImage;

    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'image_disk',
        'image_path',
        'thumbnail_path',
        'image_alt_text',
        'image_width',
        'image_height',
        'image_file_size',
        'type',
        'summary',
        'description',
        'location',
        'quantity',
        'condition',
        'is_active',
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
            'type' => FacilityType::class,
            'condition' => FacilityCondition::class,
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'quantity' => 'integer',
            'sort_order' => 'integer',
            ...$this->contentImageCasts(),
        ];
    }

    /**
     * Scope a query to only include active facilities.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include publicly visible facilities.
     *
     * A facility is publicly visible when:
     * - is_active = true
     * - is_public = true
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('is_public', true);
    }

    /**
     * Scope a query to order by sort_order, then name, then id.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id');
    }

    /**
     * Determine whether the facility is publicly visible.
     */
    public function isPubliclyVisible(): bool
    {
        return $this->is_active && $this->is_public;
    }
}
