<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeploymentAuditCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_audit_reports_production_gaps_as_warnings(): void
    {
        $this->artisan('deployment:audit')
            ->expectsOutputToContain('Hasil: 0 gagal')
            ->assertExitCode(0);
    }

    public function test_free_ai_model_for_ppdb_or_complaint_chatbot_is_flagged(): void
    {
        config([
            'ai.enabled' => true,
            'ai.default_model' => 'vendor/model:free',
            'ai.models.ppdb_chatbot_foundation' => '',
            'ai.models.complaint_chatbot_foundation' => 'vendor/paid-model',
        ]);

        $this->artisan('deployment:audit')
            ->expectsOutputToContain('Model AI berbayar untuk chatbot PPDB')
            ->expectsOutputToContain('Hasil: 0 gagal')
            ->assertExitCode(0);
    }

    public function test_production_mode_fails_when_environment_is_still_local_or_testing(): void
    {
        $this->artisan('deployment:audit', ['--production' => true])
            ->expectsOutputToContain('APP_ENV production')
            ->assertExitCode(1);
    }
}
