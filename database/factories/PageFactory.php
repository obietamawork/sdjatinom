<?php

namespace Database\Factories;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(4);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => fake()->paragraph(),
            'content' => fake()->paragraphs(3, true),
            'status' => PageStatus::Draft,
            'published_at' => null,
            'show_in_navigation' => false,
            'sort_order' => 0,
        ];
    }

    /**
     * Indicate that the page is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);
    }

    /**
     * Indicate that the page is visible in navigation.
     */
    public function inNavigation(): static
    {
        return $this->state(fn (array $attributes) => [
            'show_in_navigation' => true,
        ]);
    }

    /**
     * Indicate that the page is published and visible in navigation.
     */
    public function publishedInNavigation(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PageStatus::Published,
            'published_at' => now(),
            'show_in_navigation' => true,
        ]);
    }
}
