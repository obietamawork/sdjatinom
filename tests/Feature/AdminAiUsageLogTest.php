<?php

namespace Tests\Feature;

use App\Models\AiUsageLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminAiUsageLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_ai_usage_audit(): void
    {
        $this->get(route('admin.ai-usage.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_review_usage_metrics_without_sensitive_content(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        AiUsageLog::create([
            'request_uuid' => (string) Str::uuid(),
            'feature' => 'school_chatbot',
            'provider' => 'openrouter',
            'model' => 'safe-model',
            'resolved_model' => 'safe-model',
            'status' => 'success',
            'prompt_tokens' => 10,
            'completion_tokens' => 5,
            'total_tokens' => 15,
            'latency_ms' => 1200,
            'session_hash' => 'private-session-hash',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.ai-usage.index'))
            ->assertOk()
            ->assertSee('Audit Penggunaan AI')
            ->assertSee('Chatbot Informasi Sekolah')
            ->assertSee('safe-model')
            ->assertSee('1.200 ms')
            ->assertDontSee('private-session-hash')
            ->assertDontSee('raw_prompt')
            ->assertDontSee('raw_response');
    }

    public function test_filters_and_metrics_use_the_same_query_scope(): void
    {
        $admin = User::factory()->create(['is_active' => true]);

        AiUsageLog::create([
            'feature' => 'school_chatbot',
            'model' => 'model-a',
            'status' => 'success',
            'total_tokens' => 20,
            'latency_ms' => 1000,
            'fallback_used' => false,
        ]);
        AiUsageLog::create([
            'feature' => 'content_assistant',
            'model' => 'model-b',
            'status' => 'error',
            'error_category' => 'timeout',
            'total_tokens' => 30,
            'latency_ms' => 3000,
            'fallback_used' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.ai-usage.index', [
                'feature' => 'content_assistant',
                'status' => 'error',
                'fallback_used' => '1',
            ]))
            ->assertOk()
            ->assertSee('Asisten Konten')
            ->assertSee('model-b')
            ->assertDontSee('model-a')
            ->assertViewHas('metrics', function (array $metrics): bool {
                return $metrics['total'] === 1
                    && $metrics['error'] === 1
                    && $metrics['fallback'] === 1
                    && $metrics['total_tokens'] === 30
                    && $metrics['average_latency_ms'] === 3000;
            });
    }

    public function test_invalid_filter_is_rejected(): void
    {
        $admin = User::factory()->create(['is_active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.ai-usage.index', ['status' => 'drop-table']))
            ->assertSessionHasErrors('status');
    }
}
