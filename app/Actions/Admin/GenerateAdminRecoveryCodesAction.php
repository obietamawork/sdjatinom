<?php

namespace App\Actions\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class GenerateAdminRecoveryCodesAction
{
    public const CODE_COUNT = 8;

    /**
     * Replace all recovery codes. Only hashes are stored; the plain codes are
     * returned once so the admin can write them down.
     *
     * @return list<string>
     */
    public function execute(User $admin): array
    {
        $codes = [];

        for ($i = 0; $i < self::CODE_COUNT; $i++) {
            $codes[] = $this->makeCode();
        }

        $admin->forceFill([
            'recovery_codes' => array_map(fn (string $code) => Hash::make($this->normalize($code)), $codes),
            'recovery_codes_generated_at' => now(),
        ])->save();

        return $codes;
    }

    public static function normalize(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    private function makeCode(): string
    {
        // Unambiguous alphabet: no 0/O or 1/I/L.
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $raw = '';

        for ($i = 0; $i < 10; $i++) {
            $raw .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return substr($raw, 0, 5).'-'.substr($raw, 5);
    }
}
