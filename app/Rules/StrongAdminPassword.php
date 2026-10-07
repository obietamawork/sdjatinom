<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class StrongAdminPassword implements ValidationRule
{
    public function __construct(private readonly string $email = '') {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $normalized = Str::lower((string) $value);
        $commonPasswords = [
            'password', 'password123', 'admin', 'admin123', 'admin12345',
            'qwerty123', 'secret123', '12345678',
        ];

        if (in_array($normalized, $commonPasswords, true)) {
            $fail('Gunakan kata sandi unik, bukan kata sandi bawaan atau umum.');
        }

        if ($this->email !== '' && $normalized === Str::before(Str::lower($this->email), '@')) {
            $fail('Kata sandi tidak boleh sama dengan bagian depan email.');
        }
    }
}
