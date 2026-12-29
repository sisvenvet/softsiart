<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_token_sets_the_new_password_only_once(): void
    {
        $user = User::factory()->create();
        $payload = $this->payload($user->email, Password::createToken($user));

        $this->postJson('/api/v1/password-reset', $payload)->assertNoContent();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->postJson('/api/v1/password-reset', $payload)->assertUnprocessable();
    }

    public function test_returns_the_same_422_for_a_wrong_token_and_an_unknown_email(): void
    {
        $user = User::factory()->create();
        $error = ['token' => 'This password reset link is invalid or has expired.'];

        $this->postJson('/api/v1/password-reset', $this->payload($user->email, 'wrong'))
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($error);
        $this->postJson('/api/v1/password-reset', $this->payload('nobody@example.com', 'wrong'))
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($error);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    /**
     * @return array<string, string>
     */
    private function payload(string $email, string $token): array
    {
        return [
            'token' => $token,
            'email' => $email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ];
    }
}
