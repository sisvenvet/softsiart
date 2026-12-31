<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_lists_every_role_a_user_can_have(): void
    {
        $response = $this->actingAs(User::factory()->withRole(UserRole::DataScientist)->create())
            ->getJson('/api/v1/roles')
            ->assertOk();

        $this->assertEqualsCanonicalizing(
            array_map(fn (UserRole $role): array => [$role->value, $role->label()], UserRole::cases()),
            array_map(fn (array $role): array => [$role['slug'], $role['name']], $response->json('data')),
        );
    }

    public function test_returns_403_when_user_without_a_role_lists_roles(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/v1/roles')
            ->assertForbidden();
    }
}
