<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidImageAltText implements ValidationRule
{
    /**
     * Generic words that are not descriptive alt text.
     */
    private const GENERIC_WORDS = [
        'gambar',
        'foto',
        'image',
        'photo',
        'picture',
        'img',
        'pic',
    ];

    /**
     * Maximum allowed characters for alt text.
     */
    private const MAX_LENGTH = 160;

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Teks alternatif gambar harus berupa teks.');

            return;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            $fail('Teks alternatif gambar tidak boleh kosong.');

            return;
        }

        if (mb_strlen($trimmed) > self::MAX_LENGTH) {
            $fail('Teks alternatif gambar maksimal '.self::MAX_LENGTH.' karakter.');
        }

        // Check for HTML tags
        if ($trimmed !== strip_tags($trimmed)) {
            $fail('Teks alternatif gambar tidak boleh mengandung kode HTML.');

            return;
        }

        // Check if it looks like a URL
        if (preg_match('/^https?:\/\//i', $trimmed)) {
            $fail('Teks alternatif gambar tidak boleh berupa URL.');

            return;
        }

        // Check if it looks like a filename
        if (preg_match('/\.(jpg|jpeg|png|webp|gif|bmp|svg|tiff?|heic|avif)$/i', $trimmed)) {
            $fail('Teks alternatif gambar tidak boleh berupa nama file.');

            return;
        }

        // Check for generic single-word alt text
        if ($this->isGenericWord($trimmed)) {
            $fail('Teks alternatif gambar terlalu umum. Jelaskan isi gambar secara deskriptif.');
        }
    }

    /**
     * Normalize alt text: trim, collapse whitespace.
     */
    public static function normalize(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return null;
        }

        // Trim whitespace
        $text = trim($text);

        // Collapse multiple whitespace characters into single space
        $text = preg_replace('/\s+/u', ' ', $text);

        return $text === '' ? null : $text;
    }

    /**
     * Check if the trimmed text is a generic non-descriptive word.
     */
    private function isGenericWord(string $text): bool
    {
        $lower = mb_strtolower($text);

        return in_array($lower, self::GENERIC_WORDS, true);
    }
}
