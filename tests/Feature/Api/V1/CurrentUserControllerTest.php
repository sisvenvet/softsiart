<?php

namespace Tests\Feature\Api\V1;

use App\Models\Tool;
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
                'two_factor' => 'email',
            ]]);
    }

    public function test_returns_401_for_an_invalid_bearer_token(): void
    {
        $this->withToken('invalid')->getJson('/api/v1/user')->assertUnauthorized();
    }

    public function test_updates_name_and_email_and_clears_the_old_email_verification(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson('/api/v1/user', ['name' => 'Sam', 'email' => 'sam@example.com'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Sam');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Sam',
            'email' => 'sam@example.com',
            'email_verified_at' => null,
        ]);
    }

    public function test_keeps_the_email_verification_when_only_the_name_changes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson('/api/v1/user', ['name' => 'Sam', 'email' => $user->email])
            ->assertOk();

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_returns_422_when_the_new_email_belongs_to_someone_else(): void
    {
        $other = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->patchJson('/api/v1/user', ['name' => 'Sam', 'email' => $other->email])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('email');
    }

    public function test_deletes_the_account_but_keeps_shared_tools(): void
    {
        config(['sanctum.stateful' => ['localhost:3000']]);
        $user = User::factory()->create();
        $tool = Tool::factory()->for($user, 'creator')->create();

        // Deleting ends the session, so the request has to come from the frontend's address.
        $this->withSession(['two_factor.passed' => $user->id])
            ->actingAs($user, 'web')
            ->withHeader('Origin', 'http://localhost:3000')
            ->deleteJson('/api/v1/user', ['password' => 'password'])
            ->assertNoContent();

        $this->assertGuest('web');
        $this->assertModelMissing($user);
        $this->assertModelExists($tool);
    }

    public function test_returns_422_when_deleting_the_account_with_a_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->deleteJson('/api/v1/user', ['password' => 'wrong'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('password');

        $this->assertModelExists($user);
    }
}
