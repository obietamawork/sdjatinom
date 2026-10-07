<?php

namespace Database\Factories;

use App\Enums\PpdbApplicantStatus;
use App\Models\PpdbApplicant;
use App\Models\PpdbPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PpdbApplicant> */
class PpdbApplicantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ppdb_period_id' => PpdbPeriod::factory(),
            'registration_number' => null,
            'full_name' => fake()->name(),
            'nisn' => fake()->unique()->numerify('##########'),
            'nik' => fake()->unique()->numerify('################'),
            'gender' => fake()->randomElement(['L', 'P']),
            'birth_place' => fake()->city(),
            'birth_date' => fake()->dateTimeBetween('-12 years', '-5 years'),
            'address' => fake()->address(),
            'previous_school' => fake()->optional()->company(),
            'guardian_name' => fake()->name(),
            'guardian_relationship' => 'Orang Tua',
            'guardian_phone' => '081234567890',
            'guardian_email' => fake()->optional()->safeEmail(),
            'status' => PpdbApplicantStatus::Draft,
            'submitted_at' => null,
        ];
    }

    public function submitted(): static
    {
        return $this->state(function (array $attributes) {
            $id = fake()->unique()->numberBetween(1, 99999);

            return [
                'registration_number' => sprintf('PPDB-2026-%05d', $id),
                'status' => PpdbApplicantStatus::Submitted,
                'submitted_at' => now(),
            ];
        });
    }
}
