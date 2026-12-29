<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Recommendation;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recommendation>
 */
class RecommendationFactory extends Factory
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
            'roles' => [UserRole::Backend],
            'note' => fake()->sentence(),
        ];
    }

    /**
     * Indicate which roles the tool is recommended for.
     */
    public function forRoles(UserRole ...$roles): static
    {
        return $this->state(fn (array $attributes) => [
            'roles' => $roles,
        ]);
    }
}
