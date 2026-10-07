<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\GenerateAdminRecoveryCodesAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminProfileController extends Controller
{
    public function edit(): View
    {
        return view('admin.profile.edit');
    }

    public function update(UpdateAdminProfileRequest $request): RedirectResponse
    {
        $admin = $request->user();

        abort_unless($admin instanceof User, 403);

        $validated = $request->validated();

        DB::transaction(function () use ($admin, $validated): void {
            $admin->name = $validated['name'];
            $admin->email = strtolower($validated['email']);

            if (! empty($validated['password'])) {
                $admin->password = $validated['password'];
                $admin->remember_token = Str::random(60);
            }

            $admin->save();
        });

        $request->session()->regenerate();

        return back()->with('success', 'Profil admin berhasil diperbarui.');
    }

    public function generateRecoveryCodes(Request $request, GenerateAdminRecoveryCodesAction $action): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password:web'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
        ]);

        $admin = $request->user();

        abort_unless($admin instanceof User, 403);

        return back()->with('recovery_codes', $action->execute($admin));
    }
}
