<?php

namespace Tests\Feature\PublicWebsite;

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Enums\AchievementRecipientType;
use App\Models\Achievement;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicAchievementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
        ]);

        Cache::forget('site_settings_main');
    }

    // ================================================================
    // Basic Access
    // ================================================================

    public function test_public_index_can_be_opened(): void
    {
        $response = $this->get(route('achievements.index'));

        $response->assertStatus(200);
    }

    public function test_published_public_appears(): void
    {
        $achievement = Achievement::factory()->published()->create([
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.index'));

        $response->assertSee($achievement->title);
    }

    public function test_draft_does_not_appear(): void
    {
        $achievement = Achievement::factory()->draft()->create([
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.index'));

        $response->assertDontSee($achievement->title);
    }

    public function test_future_published_does_not_appear(): void
    {
        $achievement = Achievement::factory()->futurePublished()->create([
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.index'));

        $response->assertDontSee($achievement->title);
    }

    public function test_private_does_not_appear(): void
    {
        $achievement = Achievement::factory()->published()->create([
            'is_public' => false,
        ]);

        $response = $this->get(route('achievements.index'));

        $response->assertDontSee($achievement->title);
    }

    public function test_category_filter_works(): void
    {
        Achievement::factory()->published()->create([
            'category' => AchievementCategory::Academic,
            'title' => 'Prestasi Akademik',
            'is_public' => true,
        ]);
        Achievement::factory()->published()->create([
            'category' => AchievementCategory::NonAcademic,
            'title' => 'Prestasi Nonakademik',
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.index', ['category' => 'academic']));

        $response->assertSee('Prestasi Akademik');
        $response->assertDontSee('Prestasi Nonakademik');
    }

    public function test_level_filter_works(): void
    {
        Achievement::factory()->published()->create([
            'level' => AchievementLevel::District,
            'title' => 'Tingkat Kabupaten',
            'is_public' => true,
        ]);
        Achievement::factory()->published()->create([
            'level' => AchievementLevel::Province,
            'title' => 'Tingkat Provinsi',
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.index', ['level' => 'district']));

        $response->assertSee('Tingkat Kabupaten');
        $response->assertDontSee('Tingkat Provinsi');
    }

    public function test_recipient_type_filter_works(): void
    {
        Achievement::factory()->published()->create([
            'recipient_type' => AchievementRecipientType::Student,
            'title' => 'Prestasi Siswa',
            'is_public' => true,
        ]);
        Achievement::factory()->published()->create([
            'recipient_type' => AchievementRecipientType::Teacher,
            'title' => 'Prestasi Guru',
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.index', ['recipient_type' => 'student']));

        $response->assertSee('Prestasi Siswa');
        $response->assertDontSee('Prestasi Guru');
    }

    public function test_invalid_filter_is_safe(): void
    {
        Achievement::factory()->published()->create([
            'title' => 'Prestasi Normal',
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.index', ['category' => 'nonexistent']));

        $response->assertStatus(200);
        $response->assertSee('Prestasi Normal');
    }

    // ================================================================
    // Detail
    // ================================================================

    public function test_detail_visible_can_be_opened(): void
    {
        $achievement = Achievement::factory()->published()->create([
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertStatus(200);
        $response->assertSee($achievement->title);
    }

    public function test_detail_draft_returns_404(): void
    {
        $achievement = Achievement::factory()->draft()->create([
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertStatus(404);
    }

    public function test_detail_future_returns_404(): void
    {
        $achievement = Achievement::factory()->futurePublished()->create([
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertStatus(404);
    }

    public function test_detail_private_returns_404(): void
    {
        $achievement = Achievement::factory()->published()->create([
            'is_public' => false,
        ]);

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertStatus(404);
    }

    public function test_recipient_name_shows_when_flag_true(): void
    {
        $achievement = Achievement::factory()->published()->create([
            'recipient_name' => 'Siswa Berprestasi',
            'show_recipient_name' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertSee('Siswa Berprestasi');
    }

    public function test_recipient_name_hides_when_flag_false(): void
    {
        $achievement = Achievement::factory()->published()->create([
            'recipient_name' => 'Nama Rahasia',
            'show_recipient_name' => false,
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertDontSee('Nama Rahasia');
    }

    public function test_recipient_name_not_leaked_in_metadata(): void
    {
        $achievement = Achievement::factory()->published()->create([
            'recipient_name' => 'Nama Sensitif',
            'show_recipient_name' => false,
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertDontSee('Nama Sensitif');
    }

    public function test_description_xss_is_escaped(): void
    {
        $achievement = Achievement::factory()->published()->create([
            'description' => '<script>alert("xss")</script>',
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertDontSee('<script>', false);
        $response->assertSee('&lt;script&gt;', false);
    }

    public function test_meta_and_canonical_available(): void
    {
        $achievement = Achievement::factory()->published()->create([
            'is_public' => true,
        ]);

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertSee('rel="canonical"', false);
    }
}
