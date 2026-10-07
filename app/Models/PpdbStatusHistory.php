<?php

namespace App\Models;

use App\Enums\PpdbApplicantStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ppdb_applicant_id', 'from_status', 'to_status', 'note', 'changed_by'])]
class PpdbStatusHistory extends Model
{
    protected function casts(): array
    {
        return [
            'from_status' => PpdbApplicantStatus::class,
            'to_status' => PpdbApplicantStatus::class,
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(PpdbApplicant::class, 'ppdb_applicant_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
