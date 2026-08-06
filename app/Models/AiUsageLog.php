<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AiUsageLog extends Model
{
    protected $fillable = [
        'request_uuid',
        'feature',
        'provider',
        'model',
        'status',
        'error_category',
        'input_characters',
        'output_characters',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'latency_ms',
        'retry_count',
        'fallback_used',
        'requested_model',
        'resolved_model',
        'user_id',
        'session_hash',
    ];

    protected function casts(): array
    {
        return [
            'fallback_used' => 'boolean',
            'retry_count' => 'integer',
            'input_characters' => 'integer',
            'output_characters' => 'integer',
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'total_tokens' => 'integer',
            'latency_ms' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Boot: auto-generate UUID.
     */
    protected static function booted(): void
    {
        static::creating(function (self $log) {
            if (empty($log->request_uuid)) {
                $log->request_uuid = (string) Str::uuid();
            }
        });
    }
}
