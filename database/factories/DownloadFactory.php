<?php

namespace Database\Factories;

use App\Enums\DownloadCategory;
use App\Enums\DownloadStatus;
use App\Models\Download;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Download>
 */
class DownloadFactory extends Factory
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
            'author_id' => null,
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->randomNumber(5),
            'category' => fake()->randomElement(DownloadCategory::cases()),
            'description' => fake()->optional()->paragraph(),
            'file_disk' => 'downloads',
            'file_path' => Str::random(40).'.pdf',
            'original_name' => 'document.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size' => fake()->numberBetween(1024, 5 * 1024 * 1024),
            'status' => DownloadStatus::Draft,
            'published_at' => null,
            'sort_order' => 0,
            'download_count' => 0,
        ];
    }

    /**
     * Indicate that the download is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DownloadStatus::Draft,
            'published_at' => null,
        ]);
    }

    /**
     * Indicate that the download is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DownloadStatus::Published,
            'published_at' => now(),
        ]);
    }

    /**
     * Indicate that the download will be published in the future.
     */
    public function futurePublished(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DownloadStatus::Published,
            'published_at' => now()->addDays(7),
        ]);
    }
}
