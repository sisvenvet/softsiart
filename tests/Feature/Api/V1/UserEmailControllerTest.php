<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserEmailControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_changes_an_email_and_the_log_keeps_both_addresses(): void
    {
        $owner = User::factory()->owner()->create();
        $user = User::factory()->create(['name' => 'Sam', 'email' => 'sma@example.com']);

        $this->actingAs($owner)
            ->putJson("/api/v1/users/{$user->id}/email", ['email' => 'sam@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.email', 'sam@example.com');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'sam@example.com', 'email_verified_at' => null]);
        $this->assertDatabaseHas('activities', [
            'user_id' => $owner->id,
            'action' => 'email_changed',
            'subject' => 'Sam',
            'email' => 'sma@example.com',
            'details' => 'sam@example.com',
        ]);
    }

    public function test_saving_the_same_email_is_not_logged(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->putJson("/api/v1/users/{$user->id}/email", ['email' => $user->email, 'password' => 'password'])
            ->assertOk();

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseCount('activities', 0);
    }

    public function test_returns_422_for_a_wrong_password_or_an_email_of_someone_else(): void
    {
        $owner = User::factory()->owner()->create();
        $user = User::factory()->create(['email' => 'sam@example.com']);
        $url = "/api/v1/users/{$user->id}/email";

        $this->actingAs($owner)
            ->putJson($url, ['email' => 'new@example.com', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('password');
        $this->actingAs($owner)
            ->putJson($url, ['email' => $owner->email, 'password' => 'password'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('email');

        $this->assertSame('sam@example.com', $user->fresh()->email);
    }

    public function test_returns_403_when_a_member_changes_their_own_email(): void
    {
        $member = User::factory()->withRole(UserRole::Backend)->create(['email' => 'sam@example.com']);

        $this->actingAs($member)
            ->putJson("/api/v1/users/{$member->id}/email", ['email' => 'new@example.com', 'password' => 'password'])
            ->assertForbidden();

        $this->assertSame('sam@example.com', $member->fresh()->email);
    }
}
