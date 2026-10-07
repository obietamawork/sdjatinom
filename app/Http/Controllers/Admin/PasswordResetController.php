<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ResetAdminPasswordWithRecoveryCodeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotAdminPasswordRequest;
use App\Http\Requests\Auth\ResetAdminPasswordRequest;
use App\Http\Requests\Auth\ResetAdminPasswordWithRecoveryCodeRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function sendResetLink(ForgotAdminPasswordRequest $request): RedirectResponse
    {
        try {
            Password::sendResetLink($request->only('email'));
        } catch (Throwable $exception) {
            Log::warning('Admin password reset delivery failed.', [
                'exception' => $exception::class,
            ]);
        }

        return back()->with('success', 'Jika email tersebut cocok dengan akun admin aktif, tautan pemulihan telah dikirim.');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('admin.auth.reset-password', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function reset(ResetAdminPasswordRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                abort_unless($user->is_active, 403);

                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Tautan pemulihan tidak valid, telah kedaluwarsa, atau tidak sesuai.']);
        }

        return redirect()->route('admin.login')
            ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk kembali.');
    }

    public function recoveryCodeForm(): View
    {
        return view('admin.auth.recovery-code');
    }

    public function resetWithRecoveryCode(
        ResetAdminPasswordWithRecoveryCodeRequest $request,
        ResetAdminPasswordWithRecoveryCodeAction $action,
    ): RedirectResponse {
        $done = $action->execute(
            $request->string('email')->toString(),
            $request->string('recovery_code')->toString(),
            $request->string('password')->toString(),
        );

        if (! $done) {
            return back()->withInput($request->only('email'))
                ->withErrors(['recovery_code' => 'Email atau kode pemulihan tidak sesuai, atau kode sudah terpakai.']);
        }

        return redirect()->route('admin.login')
            ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk kembali.');
    }
}
