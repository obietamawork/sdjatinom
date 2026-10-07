<?php

namespace App\Models;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Enums\ComplaintSubmissionType;
use Database\Factories\ComplaintTicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'ticket_number', 'tracking_token_hash', 'submission_type', 'is_anonymous', 'name', 'contact', 'category',
    'title', 'chronology', 'attachment_original_name', 'attachment_stored_path',
    'attachment_mime_type', 'attachment_size', 'status', 'submitted_at',
])]
class ComplaintTicket extends Model
{
    /** @use HasFactory<ComplaintTicketFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'submission_type' => ComplaintSubmissionType::class,
            'is_anonymous' => 'boolean',
            'category' => ComplaintCategory::class,
            'status' => ComplaintStatus::class,
            'submitted_at' => 'datetime',
        ];
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ComplaintStatusHistory::class)->latest();
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(ComplaintFollowUp::class)->latest();
    }

    public function reporterLabel(): string
    {
        return $this->is_anonymous ? 'Anonim' : ($this->name ?: 'Identitas tidak dicantumkan');
    }

    public function hasAttachment(): bool
    {
        return filled($this->attachment_stored_path);
    }
}
