<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrentUserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_the_signed_in_user_even_without_a_role(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/user')
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => null,
                'role_label' => null,
            ]]);
    }

    public function test_returns_401_for_an_invalid_bearer_token(): void
    {
        $this->withToken('invalid')->getJson('/api/v1/user')->assertUnauthorized();
    }
}
