<?php

namespace Tests\Feature;

use App\Actions\Admin\GenerateAdminRecoveryCodesAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminRecoveryCodeTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'Brand!New#Pass2026x';

    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin@example.com',
            'password' => 'Current!Password2026',
            'is_active' => true,
        ], $attributes));
    }

    public function test_guest_cannot_generate_recovery_codes(): void
    {
        $this->post(route('admin.profile.recovery-codes'), ['current_password' => 'x'])
            ->assertRedirect(route('admin.login'));
    }

    public function test_generating_codes_requires_current_password(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.profile.recovery-codes'), ['current_password' => 'salah'])
            ->assertSessionHasErrors('current_password');

        $this->assertEmpty($admin->refresh()->recovery_codes);
    }

    public function test_admin_generates_eight_codes_shown_once_and_stored_hashed(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->post(route('admin.profile.recovery-codes'), ['current_password' => 'Current!Password2026'])
            ->assertSessionHas('recovery_codes');

        $codes = session('recovery_codes');
        $this->assertCount(8, $codes);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{5}-[A-Z2-9]{5}$/', $codes[0]);

        $stored = $admin->refresh()->recovery_codes;
        $this->assertCount(8, $stored);
        $this->assertStringNotContainsString(str_replace('-', '', $codes[0]), json_encode($stored));
        $this->assertTrue(Hash::check(GenerateAdminRecoveryCodesAction::normalize($codes[0]), $stored[0]));

        // Plain codes are visible on the redirect target only once.
        $this->actingAs($admin)->withSession(['recovery_codes' => $codes])
            ->get(route('admin.profile.edit'))->assertSee($codes[0]);
        $this->actingAs($admin)->get(route('admin.profile.edit'))
            ->assertDontSee($codes[0])
            ->assertSee('8 kode tersisa');

        $response->assertRedirect();
    }

    public function test_recovery_code_resets_password_and_is_single_use(): void
    {
        $admin = $this->admin();
        $codes = (new GenerateAdminRecoveryCodesAction)->execute($admin);

        $this->post(route('admin.password.recovery.update'), [
            'email' => 'ADMIN@example.com',
            'recovery_code' => strtolower($codes[2]),
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('admin.login'))->assertSessionHas('success');

        $admin->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $admin->password));
        $this->assertCount(7, $admin->recovery_codes);

        // The same code cannot be used again.
        $this->post(route('admin.password.recovery.update'), [
            'email' => 'admin@example.com',
            'recovery_code' => $codes[2],
            'password' => 'Another!Pass2026zz',
            'password_confirmation' => 'Another!Pass2026zz',
        ])->assertSessionHasErrors('recovery_code');

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $admin->refresh()->password));
    }

    public function test_wrong_code_unknown_email_and_inactive_admin_get_same_generic_error(): void
    {
        $admin = $this->admin();
        $codes = (new GenerateAdminRecoveryCodesAction)->execute($admin);
        $inactive = $this->admin(['email' => 'off@example.com', 'is_active' => false]);
        $inactiveCodes = (new GenerateAdminRecoveryCodesAction)->execute($inactive);

        $cases = [
            ['admin@example.com', 'ZZZZZ-ZZZZZ'],
            ['nobody@example.com', $codes[0]],
            ['off@example.com', $inactiveCodes[0]],
        ];

        foreach ($cases as [$email, $code]) {
            $this->post(route('admin.password.recovery.update'), [
                'email' => $email,
                'recovery_code' => $code,
                'password' => self::NEW_PASSWORD,
                'password_confirmation' => self::NEW_PASSWORD,
            ])->assertSessionHasErrors(['recovery_code' => 'Email atau kode pemulihan tidak sesuai, atau kode sudah terpakai.']);
        }

        $this->assertTrue(Hash::check('Current!Password2026', $admin->refresh()->password));
        $this->assertTrue(Hash::check('Current!Password2026', $inactive->refresh()->password));
    }

    public function test_weak_new_password_is_rejected_and_code_not_consumed(): void
    {
        $admin = $this->admin();
        $codes = (new GenerateAdminRecoveryCodesAction)->execute($admin);

        $this->post(route('admin.password.recovery.update'), [
            'email' => 'admin@example.com',
            'recovery_code' => $codes[0],
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');

        $this->assertCount(8, $admin->refresh()->recovery_codes);
    }

    public function test_regenerating_invalidates_old_codes(): void
    {
        $admin = $this->admin();
        $old = (new GenerateAdminRecoveryCodesAction)->execute($admin);
        (new GenerateAdminRecoveryCodesAction)->execute($admin->refresh());

        $this->post(route('admin.password.recovery.update'), [
            'email' => 'admin@example.com',
            'recovery_code' => $old[0],
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertSessionHasErrors('recovery_code');
    }

    public function test_recovery_pages_render_and_are_linked(): void
    {
        $this->get(route('admin.password.recovery'))->assertOk()->assertSee('Kode pemulihan');
        $this->get(route('admin.password.request'))->assertOk()->assertSee(route('admin.password.recovery'), false);
        $this->actingAs($this->admin())->get(route('admin.profile.edit'))
            ->assertOk()->assertSee('Belum ada kode pemulihan');
    }
}
