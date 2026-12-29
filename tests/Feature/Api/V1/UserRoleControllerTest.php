<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_assigns_a_role(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->putJson("/api/v1/users/{$user->id}/role", ['role' => 'designer'])
            ->assertOk()
            ->assertJsonPath('data.role', 'designer');

        $this->assertSame(UserRole::Designer, $user->fresh()->role);
    }

    public function test_owner_removes_access_with_a_null_role(): void
    {
        $user = User::factory()->withRole(UserRole::Qa)->create();

        $this->actingAs(User::factory()->owner()->create())
            ->putJson("/api/v1/users/{$user->id}/role", ['role' => null])
            ->assertOk();

        $this->assertNull($user->fresh()->role);
    }

    public function test_returns_422_for_an_unknown_role(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->putJson("/api/v1/users/{$user->id}/role", ['role' => 'superadmin'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('role');

        $this->assertNull($user->fresh()->role);
    }

    public function test_returns_403_when_non_owner_promotes_themselves(): void
    {
        $user = User::factory()->withRole(UserRole::Backend)->create();

        $this->actingAs($user)
            ->putJson("/api/v1/users/{$user->id}/role", ['role' => 'owner'])
            ->assertForbidden();

        $this->assertSame(UserRole::Backend, $user->fresh()->role);
    }

    public function test_returns_403_when_owner_changes_their_own_role(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->putJson("/api/v1/users/{$owner->id}/role", ['role' => 'qa'])
            ->assertForbidden();

        $this->assertSame(UserRole::Owner, $owner->fresh()->role);
    }

    public function test_role_cannot_be_set_through_registration_or_profile(): void
    {
        $this->postJson('/api/v1/registration', [
            'name' => 'Sam',
            'email' => 'sam@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'owner',
        ]);
        $this->patchJson('/api/v1/user', ['name' => 'Sam', 'email' => 'sam@example.com', 'role' => 'owner']);

        $this->assertDatabaseHas('users', ['email' => 'sam@example.com', 'role' => null]);
    }
}
