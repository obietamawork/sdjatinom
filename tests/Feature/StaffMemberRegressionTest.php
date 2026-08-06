<?php

namespace Tests\Feature;

use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffMemberRegressionTest extends TestCase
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

    public function test_navbar_has_guru_dan_staf_link(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Guru dan Staf');
        $response->assertSee(route('staff-members.index'));
    }

    public function test_public_staff_members_route_exists(): void
    {
        $response = $this->get('/guru-dan-staf');

        $response->assertStatus(200);
    }

    public function test_public_staff_member_detail_route_exists(): void
    {
        $member = StaffMember::factory()->teacher()->publiclyVisible()->create();

        $response = $this->get("/guru-dan-staf/{$member->slug}");

        $response->assertStatus(200);
    }

    public function test_admin_staff_members_route_is_protected(): void
    {
        $this->get('/admin/staff-members')
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_staff_members_index_works(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/staff-members')
            ->assertStatus(200);
    }

    public function test_homepage_still_works(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('SD Negeri 1 Jatinom');
    }

    public function test_login_still_works(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertStatus(200);
        $response->assertSee('Masuk Admin');
    }

    public function test_old_routes_still_available(): void
    {
        // Berita
        $response = $this->get('/berita');
        $response->assertStatus(200);

        // Pengumuman
        $response = $this->get('/pengumuman');
        $response->assertStatus(200);

        // Agenda
        $response = $this->get('/agenda');
        $response->assertStatus(200);
    }
}
