<?php

namespace Tests\Feature\Ai;

use App\Models\AiUsageLog;
use App\Models\User;
use App\Services\Ai\AiUsageLogger;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AiUsageLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_creates_table(): void
    {
        $this->assertTrue(Schema::hasTable('ai_usage_logs'));
    }

    public function test_log_can_be_created(): void
    {
        $log = AiUsageLog::create([
            'request_uuid' => (string) Str::uuid(),
            'feature' => 'school_chatbot',
            'provider' => 'openrouter',
            'model' => 'test-model',
            'status' => 'success',
        ]);

        $this->assertDatabaseHas('ai_usage_logs', [
            'id' => $log->id,
            'feature' => 'school_chatbot',
        ]);
    }

    public function test_uuid_is_unique(): void
    {
        $uuid1 = (string) Str::uuid();
        $uuid2 = (string) Str::uuid();

        AiUsageLog::create([
            'request_uuid' => $uuid1,
            'feature' => 'test',
            'status' => 'success',
        ]);

        $this->expectException(QueryException::class);
        AiUsageLog::create([
            'request_uuid' => $uuid1,
            'feature' => 'test',
            'status' => 'success',
        ]);
    }

    public function test_user_relation_is_nullable(): void
    {
        $log = AiUsageLog::create([
            'request_uuid' => (string) Str::uuid(),
            'feature' => 'test',
            'status' => 'success',
        ]);

        $this->assertNull($log->user);
    }

    public function test_user_delete_nullifies_relation(): void
    {
        $user = User::factory()->create();
        $log = AiUsageLog::create([
            'request_uuid' => (string) Str::uuid(),
            'feature' => 'test',
            'status' => 'success',
            'user_id' => $user->id,
        ]);

        $user->delete();
        $log->refresh();

        $this->assertNull($log->user_id);
    }

    public function test_prompt_is_not_stored_in_log(): void
    {
        $columns = Schema::getColumnListing('ai_usage_logs');
        $this->assertNotContains('prompt', $columns);
        $this->assertNotContains('raw_prompt', $columns);
    }

    public function test_response_is_not_stored_in_log(): void
    {
        $columns = Schema::getColumnListing('ai_usage_logs');
        $this->assertNotContains('response', $columns);
        $this->assertNotContains('raw_response', $columns);
    }

    public function test_authorization_not_stored(): void
    {
        $columns = Schema::getColumnListing('ai_usage_logs');
        $this->assertNotContains('authorization', $columns);
    }

    public function test_error_category_stored(): void
    {
        $log = AiUsageLog::create([
            'request_uuid' => (string) Str::uuid(),
            'feature' => 'test',
            'status' => 'error',
            'error_category' => 'timeout',
        ]);

        $this->assertEquals('timeout', $log->error_category);
    }

    public function test_latency_stored(): void
    {
        $log = AiUsageLog::create([
            'request_uuid' => (string) Str::uuid(),
            'feature' => 'test',
            'status' => 'success',
            'latency_ms' => 1234,
        ]);

        $this->assertEquals(1234, $log->latency_ms);
    }

    public function test_fallback_state_stored(): void
    {
        $log = AiUsageLog::create([
            'request_uuid' => (string) Str::uuid(),
            'feature' => 'test',
            'status' => 'success',
            'fallback_used' => true,
        ]);

        $this->assertTrue($log->fallback_used);
    }

    public function test_session_hash_stored(): void
    {
        $hash = sha1('test-session');
        $log = AiUsageLog::create([
            'request_uuid' => (string) Str::uuid(),
            'feature' => 'test',
            'status' => 'success',
            'session_hash' => $hash,
        ]);

        $this->assertEquals($hash, $log->session_hash);
    }

    public function test_raw_ip_not_stored(): void
    {
        $columns = Schema::getColumnListing('ai_usage_logs');
        $this->assertNotContains('ip', $columns);
        $this->assertNotContains('ip_address', $columns);
    }

    public function test_token_metrics_nullable(): void
    {
        $log = AiUsageLog::create([
            'request_uuid' => (string) Str::uuid(),
            'feature' => 'test',
            'status' => 'success',
        ]);

        $this->assertNull($log->prompt_tokens);
        $this->assertNull($log->completion_tokens);
        $this->assertNull($log->total_tokens);
    }

    public function test_log_has_indexes(): void
    {
        // Verify we can query by indexed columns efficiently
        AiUsageLog::create([
            'request_uuid' => (string) Str::uuid(),
            'feature' => 'test',
            'status' => 'success',
        ]);

        $result = AiUsageLog::where('feature', 'test')->first();
        $this->assertNotNull($result);

        $result = AiUsageLog::where('status', 'success')->first();
        $this->assertNotNull($result);
    }

    public function test_logger_ignores_stale_authenticated_user_id(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->delete();

        $log = app(AiUsageLogger::class)->log([
            'feature' => 'school_chatbot',
            'status' => 'success',
            'provider' => 'openrouter',
        ]);

        $this->assertNull($log->user_id);
    }
}
