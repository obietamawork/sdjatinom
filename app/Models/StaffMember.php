<?php

namespace App\Models;

use App\Enums\StaffMemberType;
use App\Models\Concerns\HasContentImage;
use Database\Factories\StaffMemberFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffMember extends Model
{
    /** @use HasFactory<StaffMemberFactory> */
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
        'position',
        'subject_or_duty',
        'education',
        'bio',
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
            'type' => StaffMemberType::class,
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'sort_order' => 'integer',
            ...$this->contentImageCasts(),
        ];
    }

    /**
     * Scope a query to only include active staff members.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include publicly visible staff members.
     *
     * A staff member is publicly visible when:
     * - is_active = true
     * - is_public = true
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('is_public', true);
    }

    /**
     * Scope a query to only include teachers.
     */
    public function scopeTeachers(Builder $query): Builder
    {
        return $query->where('type', StaffMemberType::Teacher);
    }

    /**
     * Scope a query to only include staff (non-teaching).
     */
    public function scopeStaff(Builder $query): Builder
    {
        return $query->where('type', StaffMemberType::Staff);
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
     * Determine whether the staff member is publicly visible.
     */
    public function isPubliclyVisible(): bool
    {
        return $this->is_active && $this->is_public;
    }
}
