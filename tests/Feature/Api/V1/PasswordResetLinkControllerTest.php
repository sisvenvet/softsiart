<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Notifications\QueuedResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetLinkControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_emails_a_link_to_the_frontend(): void
    {
        Notification::fake();
        config(['app.frontend_url' => 'https://tools.example.com']);
        $user = User::factory()->create(['email' => 'sam+ai@example.com']);

        $this->postJson('/api/v1/password-reset-link', ['email' => $user->email])->assertNoContent();

        Notification::assertSentTo($user, QueuedResetPassword::class, function (QueuedResetPassword $notification) use ($user): bool {
            $this->assertSame(
                "https://tools.example.com/reset-password/{$notification->token}?email=sam%2Bai%40example.com",
                $notification->toMail($user)->actionUrl,
            );

            return true;
        });
    }

    public function test_finds_the_account_when_the_email_is_typed_in_capitals(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'sam@example.com']);

        $this->postJson('/api/v1/password-reset-link', ['email' => 'SAM@Example.com'])->assertNoContent();

        Notification::assertSentTo($user, QueuedResetPassword::class);
    }

    public function test_returns_422_for_an_unknown_email(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/password-reset-link', ['email' => 'nobody@example.com'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['email' => 'There is no account with this email.']);

        Notification::assertNothingSent();
    }

    public function test_returns_422_for_an_invalid_email(): void
    {
        $this->postJson('/api/v1/password-reset-link', ['email' => 'nobody'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('email');
    }

    public function test_returns_429_after_six_requests_for_one_email_but_not_for_another(): void
    {
        Notification::fake();
        User::factory()->count(2)->sequence(['email' => 'sam@example.com'], ['email' => 'alex@example.com'])->create();

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->postJson('/api/v1/password-reset-link', ['email' => 'sam@example.com'])->assertNoContent();
        }

        $this->postJson('/api/v1/password-reset-link', ['email' => 'SAM@example.com'])->assertTooManyRequests();
        $this->postJson('/api/v1/password-reset-link', ['email' => 'alex@example.com'])->assertNoContent();
    }
}
