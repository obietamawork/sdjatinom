<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AdminResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AdminAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_admin_profile(): void
    {
        $this->get(route('admin.profile.edit'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_update_profile_with_current_password(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'Current!Password2026',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Administrator Sekolah',
                'email' => 'pengelola@example.com',
                'current_password' => 'Current!Password2026',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('Administrator Sekolah', $admin->name);
        $this->assertSame('pengelola@example.com', $admin->email);
    }

    public function test_profile_update_rejects_wrong_current_password(): void
    {
        $admin = User::factory()->create([
            'password' => 'Current!Password2026',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Nama Baru',
                'email' => $admin->email,
                'current_password' => 'Wrong!Password2026',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertNotSame('Nama Baru', $admin->fresh()->name);
    }

    public function test_admin_can_change_password_and_common_password_is_rejected(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'Current!Password2026',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'current_password' => 'Current!Password2026',
                'password' => 'admin123',
                'password_confirmation' => 'admin123',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'current_password' => 'Current!Password2026',
                'password' => 'New!SecurePassword2026',
                'password_confirmation' => 'New!SecurePassword2026',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('New!SecurePassword2026', $admin->fresh()->password));
    }

    public function test_password_recovery_response_does_not_reveal_account_existence(): void
    {
        Notification::fake();

        $known = User::factory()->create(['email' => 'known@example.com', 'is_active' => true]);

        $knownResponse = $this->post(route('admin.password.email'), ['email' => $known->email]);
        $unknownResponse = $this->post(route('admin.password.email'), ['email' => 'unknown@example.com']);

        $message = 'Jika email tersebut cocok dengan akun admin aktif, tautan pemulihan telah dikirim.';
        $knownResponse->assertSessionHas('success', $message);
        $unknownResponse->assertSessionHas('success', $message);
        Notification::assertSentTo($known, AdminResetPasswordNotification::class);
    }

    public function test_admin_can_reset_password_with_valid_token(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'Old!SecurePassword2026',
            'is_active' => true,
        ]);
        $token = Password::createToken($admin);

        $this->post(route('admin.password.update'), [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'Recovered!Password2026',
            'password_confirmation' => 'Recovered!Password2026',
        ])->assertRedirect(route('admin.login'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('Recovered!Password2026', $admin->fresh()->password));
    }

    public function test_invalid_reset_token_is_rejected(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com', 'is_active' => true]);

        $this->post(route('admin.password.update'), [
            'token' => 'invalid-token',
            'email' => $admin->email,
            'password' => 'Recovered!Password2026',
            'password_confirmation' => 'Recovered!Password2026',
        ])->assertSessionHasErrors('email');
    }
}
