<?php

namespace App\Services\Ai;

use App\Data\Ai\AiStructuredResult;

class AiSchemaValidator
{
    /**
     * Clean markdown JSON code fences from a string.
     */
    public function stripCodeFences(string $text): string
    {
        $text = trim($text);

        // Remove leading ```json or ``` and trailing ```
        $text = preg_replace('/^```(?:json)?\s*\n?/i', '', $text);
        $text = preg_replace('/\n?```\s*$/', '', $text);

        return trim($text);
    }

    /**
     * Validate a raw string against a schema.
     */
    public function validate(string $rawOutput, AiStructuredSchema $schema): AiStructuredResult
    {
        $cleaned = $this->stripCodeFences($rawOutput);

        // Check max output length
        if ($schema->maxOutputLength !== null && mb_strlen($cleaned) > $schema->maxOutputLength) {
            return new AiStructuredResult(
                valid: false,
                error: 'Output exceeds maximum allowed length.',
            );
        }

        // Parse JSON
        $data = json_decode($cleaned, true);

        // Models sometimes add a sentence before or after the object; use the object itself.
        if (! is_array($data)) {
            $start = strpos($cleaned, '{');
            $end = strrpos($cleaned, '}');

            if ($start !== false && $end !== false && $end > $start) {
                $data = json_decode(substr($cleaned, $start, $end - $start + 1), true);
            }
        }

        if (! is_array($data)) {
            return new AiStructuredResult(
                valid: false,
                error: 'Invalid JSON: '.json_last_error_msg(),
            );
        }

        // Only declared fields pass through: an extra field can neither break a
        // valid answer nor smuggle unvalidated data into the application.
        if ($schema->fields !== []) {
            $data = array_intersect_key($data, $schema->fields);
        }

        foreach ($schema->defaults as $field => $default) {
            if (! array_key_exists($field, $data)) {
                $data[$field] = $default;
            }
        }

        // Check required fields
        foreach ($schema->required as $field) {
            if (! array_key_exists($field, $data)) {
                return new AiStructuredResult(
                    valid: false,
                    error: "Missing required field: '{$field}'.",
                );
            }
        }

        // Check field types
        foreach ($schema->fields as $field => $expectedType) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $actual = $data[$field];

            switch ($expectedType) {
                case 'string':
                    if (! is_string($actual)) {
                        return new AiStructuredResult(
                            valid: false,
                            error: "Field '{$field}' must be a string, got ".gettype($actual).'.',
                        );
                    }
                    break;
                case 'array':
                    if (! is_array($actual)) {
                        return new AiStructuredResult(
                            valid: false,
                            error: "Field '{$field}' must be an array, got ".gettype($actual).'.',
                        );
                    }
                    break;
                case 'integer':
                    if (! is_int($actual)) {
                        return new AiStructuredResult(
                            valid: false,
                            error: "Field '{$field}' must be an integer, got ".gettype($actual).'.',
                        );
                    }
                    break;
            }
        }

        // Check enum values
        if ($schema->enums !== null) {
            foreach ($schema->enums as $field => $allowed) {
                if (! array_key_exists($field, $data)) {
                    continue;
                }
                if (! in_array($data[$field], $allowed, true)) {
                    return new AiStructuredResult(
                        valid: false,
                        error: "Field '{$field}' must be one of: ".implode(', ', $allowed).'.',
                    );
                }
            }
        }

        // Check max lengths
        if ($schema->maxLengths !== null) {
            foreach ($schema->maxLengths as $field => $maxLen) {
                if (! array_key_exists($field, $data) || ! is_string($data[$field])) {
                    continue;
                }
                if (mb_strlen($data[$field]) > $maxLen) {
                    return new AiStructuredResult(
                        valid: false,
                        error: "Field '{$field}' exceeds maximum length of {$maxLen}.",
                    );
                }
            }
        }

        return new AiStructuredResult(
            valid: true,
            data: $data,
        );
    }
}
