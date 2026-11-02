<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_index_lists_only_published_pages_as_grid(): void
    {
        Page::factory()->published()->create(['title' => 'Profil Sekolah', 'slug' => 'profil-sekolah', 'excerpt' => 'Identitas sekolah']);
        Page::factory()->published()->create(['title' => 'Sejarah Sekolah', 'slug' => 'sejarah-sekolah']);
        Page::factory()->create(['title' => 'Naskah Rahasia', 'slug' => 'naskah-rahasia']);

        $this->get(route('pages.index'))
            ->assertOk()
            ->assertSee('Halaman Sekolah')
            ->assertSee('quick-link', false)
            ->assertSee('Profil Sekolah')
            ->assertSee('Identitas sekolah')
            ->assertSee('Sejarah Sekolah')
            ->assertDontSee('Naskah Rahasia');
    }

    public function test_pages_index_shows_friendly_empty_state_with_home_button(): void
    {
        $this->get(route('pages.index'))
            ->assertOk()
            ->assertSee('Halaman belum tersedia')
            ->assertSee('Kembali ke Beranda');
    }

    public function test_navbar_information_menu_lists_published_pages_even_when_not_in_navigation(): void
    {
        Page::factory()->published()->create(['title' => 'Tata Tertib Siswa', 'slug' => 'tata-tertib', 'show_in_navigation' => false]);
        Page::factory()->create(['title' => 'Draf Internal', 'slug' => 'draf-internal']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Halaman Sekolah')
            ->assertSee(route('pages.show', 'tata-tertib'), false)
            ->assertSee(route('pages.index'), false)
            ->assertDontSee('Draf Internal');
    }

    public function test_navbar_has_no_pages_section_when_nothing_is_published(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Lihat semua halaman');
    }

    public function test_pages_index_is_linked_from_navbar_and_footer_even_when_nothing_is_published(): void
    {
        $content = $this->get(route('home'))->assertOk()->getContent();

        preg_match('/aria-labelledby="infoDropdown">(.*?)<\/ul>/s', $content, $infoMenu);
        $this->assertNotEmpty($infoMenu);
        $this->assertStringContainsString(route('pages.index'), $infoMenu[1]);
        $this->assertStringContainsString('Halaman Sekolah', $infoMenu[1]);

        preg_match('/<nav class="site-footer__nav"[^>]*>(.*?)<\/nav>/s', $content, $footerLinks);
        $this->assertNotEmpty($footerLinks);
        $this->assertStringContainsString(route('pages.index'), $footerLinks[1]);
    }

    public function test_sitemap_includes_pages_index(): void
    {
        $this->get(route('sitemap'))->assertOk()->assertSee(route('pages.index'), false);
    }

    public function test_empty_states_always_offer_a_home_button(): void
    {
        foreach (['photo-gallery.index', 'video-gallery.index', 'staff-members.index'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('Kembali ke Beranda')
                ->assertSee('belum tersedia');
        }
    }

    public function test_admin_page_list_links_published_pages_and_previews_drafts(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $published = Page::factory()->published()->create(['title' => 'Terbit', 'slug' => 'terbit']);
        $draft = Page::factory()->create(['title' => 'Masih Draf', 'slug' => 'masih-draf']);

        $this->actingAs($admin)
            ->get(route('admin.pages.index'))
            ->assertOk()
            ->assertSee(route('pages.show', $published), false)
            ->assertSee(route('admin.pages.preview', $draft), false);

        $this->actingAs($admin)
            ->get(route('admin.pages.preview', $draft))
            ->assertOk()
            ->assertSee('Pratinjau admin')
            ->assertSee('belum terbit')
            ->assertSee('noindex', false);

        $this->get(route('pages.show', $draft))->assertNotFound();
    }

    public function test_admin_page_list_does_not_present_draft_path_as_a_live_url(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        Page::factory()->create(['title' => 'Masih Draf', 'slug' => 'masih-draf']);

        $this->actingAs($admin)
            ->get(route('admin.pages.index'))
            ->assertOk()
            ->assertSee('URL publik aktif setelah halaman diterbitkan.')
            ->assertDontSee('/halaman/masih-draf');
    }

    public function test_empty_state_suggestions_skip_the_current_page_and_render_no_blank_note(): void
    {
        $response = $this->get(route('staff-members.index'))->assertOk();

        preg_match('/<div class="empty-state__suggestions"[^>]*>(.*?)<\/div>/s', $response->getContent(), $matches);
        $this->assertNotEmpty($matches);
        $this->assertStringNotContainsString(route('staff-members.index'), $matches[1]);
        $this->assertStringContainsString(route('contact.index'), $matches[1]);
        $response->assertDontSee('<p class="empty-state__note"></p>', false);
    }

    public function test_filtered_empty_state_offers_reset_and_home(): void
    {
        $this->get(route('staff-members.index', ['type' => 'teacher']))
            ->assertOk()
            ->assertSee('Profil guru belum tersedia')
            ->assertSee('Kembali ke Beranda')
            ->assertSee('Lihat Semua');
    }

    public function test_guest_cannot_use_admin_page_preview(): void
    {
        $draft = Page::factory()->create(['slug' => 'masih-draf']);

        $this->get(route('admin.pages.preview', $draft))->assertRedirect(route('admin.login'));
    }
}
