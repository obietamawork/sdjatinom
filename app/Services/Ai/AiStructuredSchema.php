<?php

namespace App\Services\Ai;

/**
 * Schema definition for structured AI output validation.
 */
readonly class AiStructuredSchema
{
    /**
     * @param  array<string, string>  $fields  Field name => expected PHP type.
     * @param  string[]  $required  Required field names.
     * @param  array<string, string[]>|null  $enums  Field name => allowed values.
     * @param  array<string, int>|null  $maxLengths  Field name => max string length.
     * @param  int|null  $maxOutputLength  Max total output string length.
     * @param  array<string, mixed>  $defaults  Safe defaults for optional structural fields.
     */
    public function __construct(
        public array $fields = [],
        public array $required = [],
        public ?array $enums = null,
        public ?array $maxLengths = null,
        public ?int $maxOutputLength = null,
        public array $defaults = [],
    ) {}

    /**
     * Factory for the default Phase 7 schema.
     */
    public static function default(): self
    {
        return new self(
            fields: [
                'answer' => 'string',
                'suggested_actions' => 'array',
                'sources' => 'array',
                'confidence' => 'string',
            ],
            required: ['answer', 'suggested_actions'],
            enums: [
                'confidence' => ['low', 'medium', 'high'],
            ],
            maxLengths: [
                'answer' => 5000,
            ],
            maxOutputLength: 10000,
            defaults: [
                'suggested_actions' => [],
                'sources' => [],
            ],
        );
    }
}
