<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Data\Ai\AiResponse;
use App\Enums\AiErrorCategory;
use App\Models\AiUsageLog;
use App\Models\User;
use App\Services\Ai\FakeAiProvider;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Without SSH the admin must be able to see whether AI works and test it in one click.
 */
class AiHealthPanelTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiProvider $fake;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fake = new FakeAiProvider;
        App::instance(AiProvider::class, $this->fake);

        Config::set('ai.enabled', true);
        Config::set('services.openrouter.api_key', 'sk-or-test');
        Config::set('ai.default_model', 'deepseek/deepseek-v4-flash');
        Config::set('ai.daily_request_limit', 2000);

        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    public function test_admin_sees_ai_status_models_and_recent_errors(): void
    {
        $this->log('success');
        $this->log('success');
        $this->log('error', AiErrorCategory::StructuredValidationFailed);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.ai-usage.index'))
            ->assertOk()
            ->assertSee('Status AI')
            ->assertSee('Aktif')
            ->assertSee('API key terpasang')
            ->assertSee('deepseek/deepseek-v4-flash')
            ->assertSee('2.000')
            ->assertSee('Validasi Respons Gagal')
            ->assertSee('Tes Koneksi AI');
    }

    public function test_status_needs_attention_when_failures_dominate(): void
    {
        $this->log('success');
        $this->log('error', AiErrorCategory::ProviderError);
        $this->log('error', AiErrorCategory::ProviderError);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.ai-usage.index'))
            ->assertSee('Perlu perhatian')
            ->assertSee('Banyak permintaan gagal');
    }

    public function test_status_flags_missing_api_key(): void
    {
        Config::set('services.openrouter.api_key', '');

        $this->actingAs(User::factory()->create())
            ->get(route('admin.ai-usage.index'))
            ->assertSee('API key belum diisi');
    }

    public function test_connection_test_reports_success(): void
    {
        $this->fake->queueStructuredSuccess(['answer' => 'OK']);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.ai-usage.test'))
            ->assertRedirect(route('admin.ai-usage.index'))
            ->assertSessionHas('success');

        $this->assertStringContainsString('Koneksi AI berhasil', session('success'));

        // Reasoning models spend tokens before answering; 20 tokens returned no content.
        $this->assertGreaterThanOrEqual(200, $this->fake->getLastRequest()['request']->maxTokens);
    }

    public function test_connection_test_explains_a_failure(): void
    {
        $this->fake->queueResponse(new AiResponse(success: false, errorCategory: AiErrorCategory::Configuration->value));

        $this->actingAs(User::factory()->create())
            ->post(route('admin.ai-usage.test'))
            ->assertRedirect(route('admin.ai-usage.index'))
            ->assertSessionHas('error');

        $this->assertStringContainsString('OPENROUTER_API_KEY', session('error'));
    }

    public function test_guest_cannot_run_connection_test(): void
    {
        $this->post(route('admin.ai-usage.test'))->assertRedirect(route('admin.login'));
        $this->assertSame(0, $this->fake->getCallCount());
    }

    private function log(string $status, ?AiErrorCategory $category = null): void
    {
        AiUsageLog::query()->create([
            'request_uuid' => (string) Str::uuid(),
            'feature' => 'school_chatbot',
            'status' => $status,
            'error_category' => $category?->value,
            'fallback_used' => $status === 'error',
        ]);
    }

    public function test_dashboard_shows_ai_status(): void
    {
        Config::set('services.openrouter.api_key', '');

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertSee('Status AI')
            ->assertSee('API key belum diisi')
            ->assertSee(route('admin.ai-usage.index'), false);
    }
}
