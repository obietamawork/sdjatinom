<?php

namespace Database\Factories;

use App\Enums\AnnouncementStatus;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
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
            'content' => fake()->paragraphs(4, true),
            'status' => AnnouncementStatus::Draft,
            'published_at' => null,
            'starts_at' => null,
            'ends_at' => null,
            'is_pinned' => false,
        ];
    }

    /**
     * Indicate that the announcement is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AnnouncementStatus::Draft,
            'published_at' => null,
        ]);
    }

    /**
     * Indicate that the announcement is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AnnouncementStatus::Published,
            'published_at' => now(),
        ]);
    }

    /**
     * Indicate that the announcement is scheduled (published but starts in the future).
     */
    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AnnouncementStatus::Published,
            'published_at' => now(),
            'starts_at' => now()->addDay(),
        ]);
    }

    /**
     * Indicate that the announcement is expired (published but ended in the past).
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AnnouncementStatus::Published,
            'published_at' => now()->subDays(10),
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDay(),
        ]);
    }

    /**
     * Indicate that the announcement is pinned.
     */
    public function pinned(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_pinned' => true,
        ]);
    }

    /**
     * Indicate that the announcement is published and pinned.
     */
    public function publishedPinned(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AnnouncementStatus::Published,
            'published_at' => now(),
            'is_pinned' => true,
        ]);
    }
}
