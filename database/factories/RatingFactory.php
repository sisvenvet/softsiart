<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Rating;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rating>
 */
class RatingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->withRole(UserRole::Backend),
            'tool_id' => Tool::factory(),
            'score' => fake()->numberBetween(1, 5),
        ];
    }
}
