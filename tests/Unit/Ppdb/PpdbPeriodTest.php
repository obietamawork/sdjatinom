<?php

namespace Tests\Unit\Ppdb;

use App\Models\PpdbPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PpdbPeriodTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_is_open_only_when_active_and_inside_schedule(): void
    {
        $open = PpdbPeriod::factory()->create();
        $inactive = PpdbPeriod::factory()->create(['is_active' => false]);
        $upcoming = PpdbPeriod::factory()->upcoming()->create();
        $closed = PpdbPeriod::factory()->closed()->create();

        $this->assertTrue($open->isOpen());
        $this->assertFalse($inactive->isOpen());
        $this->assertFalse($upcoming->isOpen());
        $this->assertFalse($closed->isOpen());
        $this->assertTrue(PpdbPeriod::query()->open()->whereKey($open)->exists());
    }
}
