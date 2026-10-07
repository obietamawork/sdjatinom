<?php

namespace Database\Factories;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Enums\ComplaintSubmissionType;
use Illuminate\Database\Eloquent\Factories\Factory;

class ComplaintTicketFactory extends Factory
{
    public function definition(): array
    {
        $anonymous = fake()->boolean();

        return [
            'ticket_number' => 'ADU-'.now()->format('Y').'-'.fake()->unique()->numerify('######'),
            'submission_type' => fake()->randomElement(ComplaintSubmissionType::cases()),
            'is_anonymous' => $anonymous,
            'name' => $anonymous ? null : fake()->name(),
            'contact' => $anonymous ? null : fake()->safeEmail(),
            'category' => fake()->randomElement(ComplaintCategory::cases()),
            'title' => fake()->sentence(5),
            'chronology' => fake()->paragraphs(2, true),
            'status' => ComplaintStatus::Received,
            'submitted_at' => now(),
        ];
    }

    public function anonymous(): static
    {
        return $this->state(fn () => [
            'is_anonymous' => true,
            'name' => null,
            'contact' => null,
        ]);
    }
}
