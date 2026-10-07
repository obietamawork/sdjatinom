<?php

namespace Database\Factories;

use App\Models\PpdbPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PpdbPeriod> */
class PpdbPeriodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'PPDB Gelombang '.fake()->unique()->numberBetween(1, 9999),
            'school_year' => '2026/2027',
            'description' => 'Penerimaan peserta didik baru SD Negeri 1 Jatinom.',
            'requirements' => "Kartu Keluarga\nAkta Kelahiran",
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'quota' => 32,
            'is_active' => true,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDay(),
        ]);
    }

    public function upcoming(): static
    {
        return $this->state(fn () => [
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addMonth(),
        ]);
    }
}
