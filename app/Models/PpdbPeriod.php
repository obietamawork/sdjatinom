<?php

namespace App\Models;

use Database\Factories\PpdbPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'school_year', 'description', 'requirements', 'starts_at', 'ends_at', 'quota', 'is_active'])]
class PpdbPeriod extends Model
{
    /** @use HasFactory<PpdbPeriodFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'quota' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function applicants(): HasMany
    {
        return $this->hasMany(PpdbApplicant::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->active()
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now());
    }

    public function isOpen(): bool
    {
        return $this->is_active
            && $this->starts_at->lessThanOrEqualTo(now())
            && $this->ends_at->greaterThanOrEqualTo(now());
    }

    public function timingLabel(): string
    {
        if (! $this->is_active) {
            return 'Tidak aktif';
        }

        if ($this->starts_at->isFuture()) {
            return 'Akan dibuka';
        }

        if ($this->ends_at->isPast()) {
            return 'Ditutup';
        }

        return 'Dibuka';
    }
}
