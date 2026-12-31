<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registers_without_a_role_and_signs_in_only_after_the_emailed_code(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/registration', $this->payload(['role' => 'owner']))
            ->assertCreated()
            ->assertExactJson(['two_factor' => 'email']);
        $this->assertGuest('web');

        $user = User::sole();
        $code = Notification::sent($user, TwoFactorCodeNotification::class)->sole()->code;
        $this->postJson('/api/v1/two-factor-challenge', ['code' => $code])
            ->assertOk()
            ->assertJsonPath('data.role', null);
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertDatabaseHas('users', ['email' => 'sam@example.com', 'role' => null]);
    }

    public function test_returns_422_when_the_email_is_taken(): void
    {
        User::factory()->create(['email' => 'sam@example.com']);

        $this->postJson('/api/v1/registration', $this->payload())
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('email');

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Sam',
            'email' => 'sam@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            ...$overrides,
        ];
    }
}
