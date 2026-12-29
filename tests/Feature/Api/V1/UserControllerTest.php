<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_lists_users_with_their_roles(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Alex']);
        User::factory()->create(['name' => 'Sam']);

        $this->actingAs($owner)
            ->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Alex', 'Sam'])
            ->assertJsonPath('data.*.role', ['owner', null])
            ->assertJsonMissingPath('data.0.password');
    }

    public function test_returns_403_when_non_owner_lists_users(): void
    {
        $this->actingAs(User::factory()->withRole(UserRole::Backend)->create())
            ->getJson('/api/v1/users')
            ->assertForbidden();
    }
}
