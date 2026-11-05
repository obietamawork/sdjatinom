<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Models\Facility;
use App\Services\Ai\FakeAiProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * /cari is a public GET page: every hit could cost an AI call. Repeated queries
 * reuse the summary and the route is throttled per IP.
 */
class AiSearchCostControlTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiProvider $fake;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fake = new FakeAiProvider;
        App::instance(AiProvider::class, $this->fake);
        Config::set('ai.features.ai_search', true);

        Facility::factory()->publiclyVisible()->create(['name' => 'Perpustakaan', 'summary' => 'Ruang baca siswa.']);
    }

    public function test_same_query_reuses_the_ai_summary(): void
    {
        $this->fake->queueStructuredSuccess(['normalized_query' => 'perpustakaan', 'summary' => 'Sekolah memiliki perpustakaan.', 'suggested_actions' => []]);

        $this->get(route('search.index', ['q' => 'perpustakaan']))->assertSee('Sekolah memiliki perpustakaan.');
        $this->get(route('search.index', ['q' => '  Perpustakaan ']))->assertSee('Sekolah memiliki perpustakaan.');

        $this->assertSame(1, $this->fake->getCallCount());
    }

    public function test_changed_content_refreshes_the_summary(): void
    {
        $this->fake->queueStructuredSuccess(['normalized_query' => 'perpustakaan', 'summary' => 'Ringkasan lama.', 'suggested_actions' => []]);
        $this->get(route('search.index', ['q' => 'perpustakaan']));

        Facility::query()->update(['summary' => 'Ruang baca siswa dengan 2.000 buku.']);

        $this->fake->queueStructuredSuccess(['normalized_query' => 'perpustakaan', 'summary' => 'Ringkasan baru.', 'suggested_actions' => []]);
        $this->get(route('search.index', ['q' => 'perpustakaan']))->assertSee('Ringkasan baru.');

        $this->assertSame(2, $this->fake->getCallCount());
    }

    public function test_failed_summary_is_not_cached(): void
    {
        $this->fake->queueProviderError();
        $this->get(route('search.index', ['q' => 'perpustakaan']));

        $this->fake->queueStructuredSuccess(['normalized_query' => 'perpustakaan', 'summary' => 'Berhasil sekarang.', 'suggested_actions' => []]);
        $this->get(route('search.index', ['q' => 'perpustakaan']))->assertSee('Berhasil sekarang.');
    }

    public function test_search_route_is_throttled_per_ip(): void
    {
        $this->assertContains('throttle:30,1', Route::getRoutes()->getByName('search.index')->gatherMiddleware());
    }
}
