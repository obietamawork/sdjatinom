<?php

namespace Database\Factories;

use App\Enums\StaffMemberType;
use App\Models\StaffMember;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StaffMember>
 */
class StaffMemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->name();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'type' => StaffMemberType::Teacher,
            'position' => fake()->jobTitle(),
            'subject_or_duty' => fake()->optional()->randomElement([
                'Matematika',
                'Bahasa Indonesia',
                'IPA',
                'IPS',
                'Pendidikan Agama',
                'PJOK',
                'Seni Budaya',
            ]),
            'education' => fake()->optional()->randomElement([
                'S1 Pendidikan Guru Sekolah Dasar',
                'S1 Pendidikan Matematika',
                'S1 Pendidikan Bahasa Indonesia',
                'S1 Pendidikan IPA',
                'S2 Manajemen Pendidikan',
                'S1 Psikologi',
                'S1 Administrasi Pendidikan',
                'D3 Akuntansi',
            ]),
            'bio' => fake()->optional()->paragraph(),
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Indicate that the staff member is a teacher.
     */
    public function teacher(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => StaffMemberType::Teacher,
            'subject_or_duty' => fake()->randomElement([
                'Matematika',
                'Bahasa Indonesia',
                'IPA',
                'Pendidikan Agama',
            ]),
        ]);
    }

    /**
     * Indicate that the staff member is a non-teaching staff.
     */
    public function staff(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => StaffMemberType::Staff,
            'subject_or_duty' => fake()->optional()->randomElement([
                'Tata Usaha',
                'Perpustakaan',
                'Kebersihan',
                'Keamanan',
            ]),
        ]);
    }

    /**
     * Indicate that the staff member is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the staff member is not publicly visible.
     */
    public function private(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_public' => false,
        ]);
    }

    /**
     * Indicate that the staff member is publicly visible.
     */
    public function publiclyVisible(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
            'is_public' => true,
        ]);
    }
}
