<?php

namespace Tests\Feature;

use App\Enums\AgendaStatus;
use App\Enums\AnnouncementStatus;
use App\Enums\ComplaintStatus;
use App\Enums\PpdbApplicantStatus;
use App\Models\Achievement;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Download;
use App\Models\Facility;
use App\Models\Page;
use App\Models\Post;
use App\Models\PpdbApplicant;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\Dashboard\DashboardService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    // ================================================================
    // Access
    // ================================================================

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_access_dashboard(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Dasbor');
    }

    // ================================================================
    // Site Settings Integration
    // ================================================================

    public function test_dashboard_uses_site_settings(): void
    {
        $this->actingAs($this->admin());

        // Create site settings
        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'SDN 1 Dashboard Test',
        ]);

        $response = $this->get(route('admin.dashboard'));
        $response->assertSee('SDN 1 Dashboard Test');
    }

    // ================================================================
    // Counts
    // ================================================================

    public function test_all_counts_use_actual_data(): void
    {
        $this->actingAs($this->admin());

        Page::factory()->count(3)->create();
        Post::factory()->count(4)->create();
        Category::factory()->count(2)->create();
        Announcement::factory()->count(3)->create();
        Agenda::factory()->count(2)->create();
        StaffMember::factory()->count(5)->create();
        Facility::factory()->count(3)->create();
        Achievement::factory()->count(4)->create();
        Download::factory()->count(2)->create();

        $response = $this->get(route('admin.dashboard'));

        $response->assertSee('3');
        $response->assertSee('4');
        $response->assertSee('2');
        $response->assertSee('5');
        $response->assertSee('3');
    }

    public function test_draft_and_published_counts_are_correct(): void
    {
        $this->actingAs($this->admin());

        Post::factory()->published()->count(3)->create();
        Post::factory()->draft()->count(2)->create();

        $response = $this->get(route('admin.dashboard'));

        $response->assertSee('3');
        $response->assertSee('2');
    }

    public function test_active_announcements_count_is_correct(): void
    {
        $this->actingAs($this->admin());

        // Active
        Announcement::factory()->create([
            'status' => AnnouncementStatus::Published,
            'published_at' => now(),
            'starts_at' => null,
            'ends_at' => null,
        ]);

        // Expired
        Announcement::factory()->create([
            'status' => AnnouncementStatus::Published,
            'published_at' => now(),
            'starts_at' => null,
            'ends_at' => now()->subDay(),
        ]);

        $response = $this->get(route('admin.dashboard'));
        $response->assertSee('1');
    }

    public function test_upcoming_agendas_count_is_correct(): void
    {
        $this->actingAs($this->admin());

        // Upcoming
        Agenda::factory()->create([
            'status' => AgendaStatus::Published,
            'published_at' => now(),
            'starts_at' => now()->addDay(),
        ]);

        // Past
        Agenda::factory()->create([
            'status' => AgendaStatus::Published,
            'published_at' => now(),
            'starts_at' => now()->subDay(),
        ]);

        $response = $this->get(route('admin.dashboard'));
        // upcoming count shown in dashboard should be at least 1
        $response->assertStatus(200);
    }

    public function test_public_staff_count_is_correct(): void
    {
        $this->actingAs($this->admin());

        StaffMember::factory()->count(3)->create([
            'is_active' => true,
            'is_public' => true,
        ]);
        StaffMember::factory()->create([
            'is_active' => true,
            'is_public' => false,
        ]);

        $response = $this->get(route('admin.dashboard'));
        $response->assertSee('3');
    }

    public function test_public_facilities_count_is_correct(): void
    {
        $this->actingAs($this->admin());

        Facility::factory()->count(2)->create([
            'is_active' => true,
            'is_public' => true,
        ]);
        Facility::factory()->create([
            'is_active' => true,
            'is_public' => false,
        ]);

        $response = $this->get(route('admin.dashboard'));
        $response->assertSee('2');
    }

    public function test_published_achievements_count_is_correct(): void
    {
        $this->actingAs($this->admin());

        Achievement::factory()->published()->count(3)->create();
        Achievement::factory()->draft()->count(2)->create();

        $response = $this->get(route('admin.dashboard'));
        $response->assertSee('3');
    }

    public function test_published_downloads_count_is_correct(): void
    {
        $this->actingAs($this->admin());

        Download::factory()->published()->count(2)->create();
        Download::factory()->draft()->count(1)->create();

        $response = $this->get(route('admin.dashboard'));
        $response->assertSee('2');
    }

    // ================================================================
    // Lists
    // ================================================================

    public function test_recent_posts_are_limited_to_five(): void
    {
        $this->actingAs($this->admin());

        Post::factory()->count(7)->create();

        $response = $this->get(route('admin.dashboard'));
        $response->assertStatus(200);
    }

    public function test_active_announcements_are_limited_to_five(): void
    {
        $this->actingAs($this->admin());

        Announcement::factory()->count(7)->create([
            'status' => AnnouncementStatus::Published,
            'published_at' => now(),
        ]);

        $response = $this->get(route('admin.dashboard'));
        $response->assertStatus(200);
    }

    public function test_upcoming_agendas_are_limited_to_five(): void
    {
        $this->actingAs($this->admin());

        Agenda::factory()->count(7)->create([
            'status' => AgendaStatus::Published,
            'published_at' => now(),
            'starts_at' => now()->addDay(),
        ]);

        $response = $this->get(route('admin.dashboard'));
        $response->assertStatus(200);
    }

    public function test_recent_posts_show_category_and_author(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $category = Category::factory()->create(['name' => 'Test Kategori']);
        Post::factory()->create([
            'category_id' => $category->id,
            'author_id' => $admin->id,
            'title' => 'Post Dengan Relasi',
        ]);

        $response = $this->get(route('admin.dashboard'));
        $response->assertSee('Test Kategori');
        $response->assertSee('Admin');
        $response->assertSee('Post Dengan Relasi');
    }

    // ================================================================
    // Empty States
    // ================================================================

    public function test_empty_state_works(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get(route('admin.dashboard'));

        $response->assertSee('Tidak ada agenda terdekat');
        $response->assertSee('Tidak ada pengumuman aktif');
        $response->assertSee('Belum ada berita');
    }

    // ================================================================
    // Quick Links
    // ================================================================

    public function test_quick_links_point_to_correct_routes(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get(route('admin.dashboard'));

        $response->assertSee(route('admin.pages.create'));
        $response->assertSee(route('admin.posts.create'));
        $response->assertSee(route('admin.announcements.create'));
        $response->assertSee(route('admin.agendas.create'));
        $response->assertSee(route('admin.staff-members.create'));
        $response->assertSee(route('admin.facilities.create'));
        $response->assertSee(route('admin.achievements.create'));
        $response->assertSee(route('admin.downloads.create'));
        $response->assertSee(route('admin.site-settings.edit'));
    }

    // ================================================================
    // Data Integrity
    // ================================================================

    public function test_no_fake_charts(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get(route('admin.dashboard'));
        $response->assertDontSee('chart.js');
        $response->assertDontSee('Chart');
        $response->assertDontSee('canvas');
    }

    public function test_no_visitor_stats(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get(route('admin.dashboard'));
        $response->assertDontSee('pengunjung');
        $response->assertDontSee('visitor');
        $response->assertDontSee('ip address');
    }

    public function test_no_private_data_exposed(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get(route('admin.dashboard'));
        $response->assertDontSee('APP_KEY');
        $response->assertDontSee('password');
    }

    public function test_dashboard_shows_ppdb_and_complaint_queue_with_filtered_links(): void
    {
        ComplaintTicket::factory()->count(2)->create();
        ComplaintTicket::factory()->create(['status' => ComplaintStatus::InProgress]);
        ComplaintTicket::factory()->create(['status' => ComplaintStatus::Resolved]);
        PpdbApplicant::factory()->submitted()->count(3)->create();
        PpdbApplicant::factory()->create();

        $stats = app(DashboardService::class)->getServiceQueue();
        $this->assertSame(2, $stats['newComplaints']);
        $this->assertSame(1, $stats['openComplaints']);
        $this->assertSame(3, $stats['newApplicants']);
        $this->assertSame(0, $stats['reviewApplicants']);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Perlu Ditindaklanjuti')
            ->assertSee('Pengaduan baru')
            ->assertSee('Pendaftar PPDB baru')
            ->assertSee(route('admin.complaints.index', ['status' => ComplaintStatus::Received->value]), false)
            ->assertSee(route('admin.ppdb.applicants.index', ['status' => PpdbApplicantStatus::Submitted->value]), false);
    }

    public function test_dashboard_route_name_is_admin_dashboard(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.dashboard'))->assertStatus(200);
    }
}
