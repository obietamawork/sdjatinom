<?php

namespace Database\Factories;

use App\Enums\FacilityCondition;
use App\Enums\FacilityType;
use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Ruang Kelas A',
            'Ruang Kelas B',
            'Ruang Kelas C',
            'Perpustakaan',
            'Laboratorium Komputer',
            'Ruang UKS',
            'Toilet Siswa',
            'Toilet Guru',
            'Lapangan Upacara',
            'Lapangan Olahraga',
            'Mushola',
            'Kantin Sekolah',
            'Parkir Sepeda',
            'Ruang Guru',
            'Ruang Kepala Sekolah',
            'Aula Serbaguna',
        ]);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'type' => fake()->randomElement(FacilityType::cases()),
            'summary' => fake()->sentence(),
            'description' => fake()->paragraphs(3, true),
            'location' => fake()->optional()->randomElement([
                'Lantai 1',
                'Lantai 2',
                'Barat',
                'Timur',
                'Depan',
                'Belakang',
            ]),
            'quantity' => fake()->optional()->numberBetween(1, 20),
            'condition' => fake()->randomElement(FacilityCondition::cases()),
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Indicate that the facility is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the facility is not publicly visible.
     */
    public function private(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_public' => false,
        ]);
    }

    /**
     * Indicate that the facility is publicly visible.
     */
    public function publiclyVisible(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
            'is_public' => true,
        ]);
    }
}
