<?php

namespace Database\Factories;

use App\Enums\AgendaStatus;
use App\Models\Agenda;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Agenda>
 */
class AgendaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(6);

        return [
            'author_id' => User::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'summary' => fake()->paragraph(),
            'description' => fake()->paragraphs(4, true),
            'location' => fake()->optional()->city(),
            'status' => AgendaStatus::Draft,
            'published_at' => null,
            'starts_at' => now()->addDays(7),
            'ends_at' => now()->addDays(7)->addHours(2),
            'is_featured' => false,
        ];
    }

    /**
     * Indicate that the agenda is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AgendaStatus::Draft,
            'published_at' => null,
        ]);
    }

    /**
     * Indicate that the agenda is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AgendaStatus::Published,
            'published_at' => now(),
        ]);
    }

    /**
     * Indicate that the agenda is upcoming (starts in the future).
     */
    public function upcoming(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AgendaStatus::Published,
            'published_at' => now(),
            'starts_at' => now()->addDays(7),
            'ends_at' => now()->addDays(7)->addHours(2),
        ]);
    }

    /**
     * Indicate that the agenda is ongoing (currently happening).
     */
    public function ongoing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AgendaStatus::Published,
            'published_at' => now(),
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ]);
    }

    /**
     * Indicate that the agenda is past (already finished).
     */
    public function past(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AgendaStatus::Published,
            'published_at' => now()->subDays(10),
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDays(10)->addHours(2),
        ]);
    }

    /**
     * Indicate that the agenda is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    /**
     * Indicate that the agenda is published and featured.
     */
    public function publishedFeatured(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AgendaStatus::Published,
            'published_at' => now(),
            'is_featured' => true,
        ]);
    }
}
