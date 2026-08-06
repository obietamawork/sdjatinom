<?php

namespace Database\Factories;

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Enums\AchievementRecipientType;
use App\Enums\AchievementStatus;
use App\Models\Achievement;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Achievement>
 */
class AchievementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(3);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'category' => fake()->randomElement(AchievementCategory::cases()),
            'level' => fake()->randomElement(AchievementLevel::cases()),
            'recipient_type' => fake()->randomElement(AchievementRecipientType::cases()),
            'recipient_name' => fake()->optional(0.6)->name(),
            'show_recipient_name' => false,
            'organizer' => fake()->optional()->randomElement([
                'Kemdikbud',
                'Dinas Pendidikan',
                'Panitia Lomba',
                'Kemenag',
            ]),
            'achievement_date' => fake()->dateTimeBetween('-2 years', 'now'),
            'summary' => fake()->sentence(),
            'description' => fake()->optional()->paragraphs(3, true),
            'status' => AchievementStatus::Draft,
            'published_at' => null,
            'is_featured' => false,
            'is_public' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Indicate that the achievement is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AchievementStatus::Draft,
            'published_at' => null,
        ]);
    }

    /**
     * Indicate that the achievement is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AchievementStatus::Published,
            'published_at' => now(),
        ]);
    }

    /**
     * Indicate that the achievement will be published in the future.
     */
    public function futurePublished(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AchievementStatus::Published,
            'published_at' => now()->addDays(7),
        ]);
    }

    /**
     * Indicate that the achievement is not publicly visible.
     */
    public function private(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_public' => false,
        ]);
    }

    /**
     * Indicate that the achievement is publicly visible.
     */
    public function publiclyVisible(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AchievementStatus::Published,
            'published_at' => now(),
            'is_public' => true,
        ]);
    }

    /**
     * Indicate that the achievement is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    /**
     * Indicate that the recipient name should be shown.
     */
    public function showRecipientName(): static
    {
        return $this->state(fn (array $attributes) => [
            'recipient_name' => fake()->name(),
            'show_recipient_name' => true,
        ]);
    }
}
