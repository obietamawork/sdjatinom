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

    public function test_production_mode_fails_when_environment_is_still_local_or_testing(): void
    {
        $this->artisan('deployment:audit', ['--production' => true])
            ->expectsOutputToContain('APP_ENV production')
            ->assertExitCode(1);
    }
}
