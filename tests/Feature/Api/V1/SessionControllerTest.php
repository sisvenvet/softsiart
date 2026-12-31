<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_credentials_ask_for_a_code_without_signing_in(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/session', ['email' => $user->email, 'password' => 'password'])
            ->assertAccepted()
            ->assertExactJson(['two_factor' => 'email']);

        $this->assertGuest('web');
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
