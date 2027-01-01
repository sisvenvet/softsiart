<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Comment;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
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
            'body' => fake()->sentence(),
        ];
    }
}
