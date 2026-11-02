<?php

namespace App\Models;

use App\Enums\PpdbApplicantStatus;
use App\Services\Ppdb\PpdbDocumentStorage;
use Database\Factories\PpdbApplicantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'ppdb_period_id', 'registration_number', 'tracking_token_hash', 'full_name', 'nisn', 'nik', 'gender',
    'birth_place', 'birth_date', 'address', 'previous_school', 'guardian_name',
    'guardian_relationship', 'guardian_phone', 'guardian_email', 'status', 'submitted_at',
])]
class PpdbApplicant extends Model
{
    /** @use HasFactory<PpdbApplicantFactory> */
    use HasFactory;

    use Prunable;

    /**
     * Abandoned drafts: never submitted and older than the configured TTL.
     * The session that owned them has long expired, so nobody can resume them.
     */
    public function prunable(): Builder
    {
        return static::query()
            ->where('status', PpdbApplicantStatus::Draft)
            ->where('updated_at', '<=', now()->subHours((int) config('ppdb.draft_ttl_hours', 48)));
    }

    /**
     * Remove the private KK/akta files before the draft row is deleted.
     */
    protected function pruning(): void
    {
        $storage = app(PpdbDocumentStorage::class);

        foreach ($this->documents()->pluck('stored_path')->filter() as $path) {
            $storage->delete($path);
        }
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'status' => PpdbApplicantStatus::class,
            'submitted_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PpdbPeriod::class, 'ppdb_period_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PpdbDocument::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(PpdbStatusHistory::class)->latest();
    }

    public function consent(): HasOne
    {
        return $this->hasOne(PpdbConsent::class);
    }

    public function genderLabel(): string
    {
        return $this->gender === 'L' ? 'Laki-laki' : 'Perempuan';
    }
}
