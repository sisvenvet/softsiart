<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserPasswordControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_changes_the_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/v1/user/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertNoContent();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_returns_422_when_the_current_password_is_wrong(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/v1/user/password', [
                'current_password' => 'wrong',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['current_password' => 'The password is incorrect.']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_returns_429_after_six_attempts_in_a_minute(): void
    {
        $this->actingAs(User::factory()->create());

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->putJson('/api/v1/user/password', ['current_password' => 'wrong'])->assertUnprocessable();
        }

        $this->putJson('/api/v1/user/password', ['current_password' => 'wrong'])->assertTooManyRequests();
    }
}
