<?php

namespace App\Models;

use App\Enums\PpdbDocumentType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ppdb_applicant_id', 'type', 'original_name', 'stored_path', 'mime_type', 'size'])]
class PpdbDocument extends Model
{
    protected function casts(): array
    {
        return [
            'type' => PpdbDocumentType::class,
            'size' => 'integer',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(PpdbApplicant::class, 'ppdb_applicant_id');
    }
}
