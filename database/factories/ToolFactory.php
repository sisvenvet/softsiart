<?php

namespace Database\Factories;

use App\Enums\ToolStatus;
use App\Enums\ToolType;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tool>
 */
class ToolFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(2, true),
            'status' => ToolStatus::Approved,
            'type' => fake()->randomElement(ToolType::cases()),
            'url' => 'https://example.com/'.fake()->unique()->uuid(),
            'description' => fake()->paragraph(),
            'how_to_use' => fake()->paragraph(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => ToolStatus::Pending]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => ToolStatus::Rejected]);
    }
}
