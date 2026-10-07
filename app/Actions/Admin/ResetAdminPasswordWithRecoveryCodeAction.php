<?php

namespace App\Actions\Admin;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetAdminPasswordWithRecoveryCodeAction
{
    /**
     * Consume one recovery code and set a new password.
     * Returns false for any mismatch so callers can show one generic message.
     */
    public function execute(string $email, string $code, string $newPassword): bool
    {
        $normalized = GenerateAdminRecoveryCodesAction::normalize($code);

        return DB::transaction(function () use ($email, $normalized, $newPassword): bool {
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [strtolower(trim($email))])
                ->lockForUpdate()
                ->first();

            $hashes = $user?->recovery_codes ?? [];

            if (! $user || ! $user->is_active || $hashes === []) {
                // Equalise timing so the response does not reveal whether the email exists.
                Hash::make($normalized);

                return false;
            }

            $matched = null;

            foreach ($hashes as $index => $hash) {
                if ($normalized !== '' && Hash::check($normalized, $hash)) {
                    $matched = $index;
                    break;
                }
            }

            if ($matched === null) {
                return false;
            }

            unset($hashes[$matched]);

            $user->forceFill([
                'password' => $newPassword,
                'remember_token' => Str::random(60),
                'recovery_codes' => array_values($hashes),
            ])->save();

            event(new PasswordReset($user));

            return true;
        });
    }
}
