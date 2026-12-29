<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_credentials_sign_in_and_return_the_user(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/session', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->assertAuthenticatedAs($user);
    }

    public function test_returns_422_for_a_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/session', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['email' => 'These credentials do not match our records.']);

        $this->assertGuest();
    }

    public function test_signs_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->deleteJson('/api/v1/session')
            ->assertNoContent();

        $this->assertGuest('web');
    }
}
