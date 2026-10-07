<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ppdb_applicant_id', 'consent_version', 'consented_at', 'ip_address', 'user_agent'])]
class PpdbConsent extends Model
{
    protected function casts(): array
    {
        return ['consented_at' => 'datetime'];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(PpdbApplicant::class, 'ppdb_applicant_id');
    }
}
