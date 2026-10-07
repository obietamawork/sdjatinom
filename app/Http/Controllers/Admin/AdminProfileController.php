<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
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
}
