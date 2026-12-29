<?php

namespace Database\Factories;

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
            'type' => fake()->randomElement(ToolType::cases()),
            'url' => 'https://example.com/'.fake()->unique()->uuid(),
            'description' => fake()->paragraph(),
            'how_to_use' => fake()->paragraph(),
        ];
    }
}
