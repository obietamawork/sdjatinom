<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            PreventRequestForgery::class,
        ]);
    }

    protected function admin(): User
    {
        return User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'is_active' => true,
        ]);
    }

    protected function inactiveUser(): User
    {
        return User::factory()->create([
            'name' => 'Inactive',
            'email' => 'inactive@example.com',
            'is_active' => false,
        ]);
    }

    public function test_login_page_can_be_opened_by_guest(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertStatus(200);
        $response->assertSee('Masuk Admin');
    }

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirect(route('admin.login'));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirect();
        $this->assertGuest();
    }

    public function test_active_admin_can_login(): void
    {
        $admin = $this->admin();

        $response = $this->post(route('admin.login.store'), [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_last_login_at_is_updated_on_login(): void
    {
        $admin = $this->admin();
        $this->assertNull($admin->fresh()->last_login_at);

        $this->post(route('admin.login.store'), [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->assertNotNull($admin->fresh()->last_login_at);
    }

    public function test_login_fails_with_wrong_email(): void
    {
        $this->admin();

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'wrong@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->admin();

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $this->inactiveUser();

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'inactive@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_error_message_does_not_leak_email_existence(): void
    {
        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'nonexistent@example.com',
            'password' => 'any-password',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHas('error', 'Email atau kata sandi tidak sesuai.');
    }

    public function test_remember_me_is_accepted(): void
    {
        $this->admin();

        $response = $this->post(route('admin.login.store'), [
            'email' => 'admin@example.com',
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_authenticated_admin_can_access_dashboard(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Selamat datang');
    }

    public function test_authenticated_admin_does_not_need_login_page(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.login'));

        // Guest middleware redirects authenticated users
        $response->assertRedirect();
    }

    public function test_logout_works(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);
        $this->assertAuthenticated();

        $response = $this->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHas('success');
    }

    public function test_logout_uses_post(): void
    {
        $routes = app()->make('router')->getRoutes();
        $route = $routes->getByName('admin.logout');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertNotContains('GET', $route->methods());
    }

    public function test_session_is_not_authenticated_after_logout(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);
        $this->assertAuthenticated();

        $this->post(route('admin.logout'));

        $this->assertGuest();
    }

    public function test_no_public_registration_route_exists(): void
    {
        $routes = collect(app()->make('router')->getRoutes()->getRoutesByName());

        $this->assertFalse($routes->has('register'));
        $this->assertFalse($routes->has('admin.register'));
    }

    public function test_admin_create_command_creates_user_with_hashed_password(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Nama admin', 'Test Admin')
            ->expectsQuestion('Email admin', 'testadmin@example.com')
            ->expectsQuestion('Kata sandi', 'SdnJatinom!2026')
            ->expectsQuestion('Konfirmasi kata sandi', 'SdnJatinom!2026')
            ->assertExitCode(0);

        $user = User::where('email', 'testadmin@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNotEquals('SdnJatinom!2026', $user->password);
        $this->assertTrue(password_verify('SdnJatinom!2026', $user->password));
    }

    public function test_rate_limit_blocks_after_too_many_attempts(): void
    {
        $attempts = 6;

        for ($i = 0; $i < $attempts; $i++) {
            $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
                'email' => 'attacker@example.com',
                'password' => 'wrong-password',
            ]);
        }

        $lastResponse = $response ?? null;
        $this->assertNotNull($lastResponse);
        $lastResponse->assertRedirect(route('admin.login'));
        $lastResponse->assertSessionHas('error');
        $error = session('error');
        $this->assertStringContainsString('detik', $error ?? '');
    }

    public function test_seeder_does_not_create_admin_in_production(): void
    {
        $this->app['env'] = 'production';

        // Invoke the seeder directly so Laravel's production confirmation
        // prompt does not turn this regression test into an interactive test.
        app(DatabaseSeeder::class)->run();

        // Keep the application environment isolated for the remaining tests.
        $this->app['env'] = 'testing';

        $this->assertCount(0, User::all());
    }

    public function test_seeder_does_not_create_default_admin_in_local_or_testing(): void
    {
        app(DatabaseSeeder::class)->run();

        $this->assertCount(0, User::all());
    }

    public function test_admin_create_command_rejects_common_default_password(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Nama admin', 'Unsafe Admin')
            ->expectsQuestion('Email admin', 'unsafe@example.com')
            ->expectsQuestion('Kata sandi', 'password')
            ->expectsQuestion('Konfirmasi kata sandi', 'password')
            ->expectsOutput('Gunakan kata sandi unik, bukan kata sandi bawaan atau umum.');

        $this->assertDatabaseMissing('users', ['email' => 'unsafe@example.com']);
    }

    public function test_admin_create_command_creates_admin_when_none_exists(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Nama admin', 'New Admin')
            ->expectsQuestion('Email admin', 'newadmin@example.com')
            ->expectsQuestion('Kata sandi', 'SdnJatinom!2026')
            ->expectsQuestion('Konfirmasi kata sandi', 'SdnJatinom!2026')
            ->assertExitCode(0);

        $user = User::where('email', 'newadmin@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->is_active);
        $this->assertNotEquals('SdnJatinom!2026', $user->password);
        $this->assertTrue(password_verify('SdnJatinom!2026', $user->password));
    }

    public function test_admin_create_command_does_not_create_second_active_admin(): void
    {
        $this->admin();

        $this->artisan('admin:create')
            ->expectsQuestion('Akun admin aktif sudah ada: Admin (admin@example.com). Perbarui akun ini?', false)
            ->assertExitCode(0);

        $this->assertCount(1, User::where('is_active', true)->get());
    }

    public function test_admin_create_command_updates_admin_after_confirmation(): void
    {
        $this->admin();

        $this->artisan('admin:create')
            ->expectsQuestion('Akun admin aktif sudah ada: Admin (admin@example.com). Perbarui akun ini?', true)
            ->expectsQuestion('Nama admin', 'Updated Admin')
            ->expectsQuestion('Email admin', 'admin@example.com')
            ->expectsQuestion('Kata sandi (kosongkan untuk tidak mengubah)', '')
            ->assertExitCode(0);

        $user = User::where('email', 'admin@example.com')->first();
        $this->assertEquals('Updated Admin', $user->name);
    }

    public function test_admin_password_is_stored_as_hash(): void
    {
        $this->admin();

        $admin = User::where('email', 'admin@example.com')->first();
        $this->assertNotEquals('password', $admin->password);
        $this->assertTrue(password_verify('password', $admin->password));
    }

    public function test_logout_uses_csrf_in_browser_form(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertSee('<input', escape: false);
        $response->assertSee('name="_token"', escape: false);
    }
}
