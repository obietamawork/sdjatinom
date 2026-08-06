<?php

namespace App\Models;

use App\Models\Concerns\HasContentImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    use HasContentImage;

    protected $fillable = [
        'title',
        'subtitle',
        'button_label',
        'button_url',
        'is_active',
        'sort_order',
        'image_disk',
        'image_path',
        'thumbnail_path',
        'image_alt_text',
        'image_width',
        'image_height',
        'image_file_size',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            ...$this->contentImageCasts(),
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('created_at');
    }

    public function getPathAttribute(): ?string
    {
        return $this->image_path;
    }

    public function getFilenameAttribute(): string
    {
        return basename((string) $this->image_path);
    }

    public function getDiskAttribute(): string
    {
        return $this->image_disk;
    }

    public function getWidthAttribute(): ?int
    {
        return $this->image_width;
    }

    public function getHeightAttribute(): ?int
    {
        return $this->image_height;
    }

    public function getAltTextAttribute(): string
    {
        return $this->image_alt_text;
    }

    public function getCaptionAttribute(): ?string
    {
        return $this->subtitle;
    }

    public function getVariantSubdirectoryAttribute(): string
    {
        return 'hero-slides';
    }
}
