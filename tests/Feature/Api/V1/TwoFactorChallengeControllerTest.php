<?php

namespace Tests\Feature\Api\V1;

use App\Enums\TwoFactorMethod;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\Channels\TelegramChannel;
use App\Notifications\TwoFactorCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorChallengeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['sanctum.stateful' => ['localhost:3000']]);
        $this->withHeader('Origin', 'http://localhost:3000');
        Notification::fake();
    }

    public function test_owner_signs_in_with_a_password_and_the_emailed_code(): void
    {
        $owner = User::factory()->owner()->create();

        $this->enterPassword($owner);
        $this->assertGuest('web');
        $this->getJson('/api/v1/user')->assertUnauthorized();

        $this->postJson('/api/v1/two-factor-challenge', ['code' => $this->codeFor($owner)])
            ->assertOk()
            ->assertJsonPath('data.id', $owner->id);
        $this->assertAuthenticatedAs($owner, 'web');
        $this->getJson('/api/v1/users')->assertOk();
    }

    public function test_everyone_needs_a_code_even_without_choosing_a_method(): void
    {
        $this->enterPassword(User::factory()->withRole(UserRole::Qa)->create());
        $this->enterPassword(User::factory()->create());

        $this->assertGuest('web');
    }

    public function test_returns_422_for_a_wrong_code(): void
    {
        $owner = User::factory()->owner()->create();
        $this->enterPassword($owner);

        $this->postJson('/api/v1/two-factor-challenge', ['code' => $this->wrongCodeFor($owner)])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['code' => 'This code is wrong or has expired.']);

        $this->assertGuest('web');
    }

    public function test_returns_422_for_an_expired_code(): void
    {
        $owner = User::factory()->owner()->create();
        $this->enterPassword($owner);

        $this->travel(11)->minutes();

        $this->postJson('/api/v1/two-factor-challenge', ['code' => $this->codeFor($owner)])->assertUnprocessable();
        $this->assertGuest('web');
    }

    public function test_returns_429_after_five_wrong_codes_even_for_the_right_one_after_signing_in_again(): void
    {
        $owner = User::factory()->owner()->create();
        $this->enterPassword($owner);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/two-factor-challenge', ['code' => $this->wrongCodeFor($owner)])->assertUnprocessable();
        }
        $this->enterPassword($owner);

        $this->postJson('/api/v1/two-factor-challenge', ['code' => $this->codeFor($owner)])->assertTooManyRequests();
        $this->assertGuest('web');
    }

    public function test_a_new_code_replaces_the_previous_one(): void
    {
        $owner = User::factory()->owner()->create();
        $this->enterPassword($owner);

        $this->putJson('/api/v1/two-factor-challenge')->assertOk();

        Notification::assertSentToTimes($owner, TwoFactorCodeNotification::class, 2);
        $this->postJson('/api/v1/two-factor-challenge', ['code' => $this->codeFor($owner)])->assertOk();
    }

    public function test_returns_429_after_five_emails(): void
    {
        $owner = User::factory()->owner()->create();
        $this->enterPassword($owner);

        for ($email = 2; $email <= 5; $email++) {
            $this->putJson('/api/v1/two-factor-challenge')->assertOk();
        }

        $this->putJson('/api/v1/two-factor-challenge')->assertTooManyRequests();
        Notification::assertSentToTimes($owner, TwoFactorCodeNotification::class, 5);
    }

    public function test_returns_401_without_a_password_first(): void
    {
        $this->postJson('/api/v1/two-factor-challenge', ['code' => '123456'])->assertUnauthorized();
        $this->putJson('/api/v1/two-factor-challenge')->assertUnauthorized();

        Notification::assertNothingSent();
    }

    public function test_session_that_began_without_a_code_ends(): void
    {
        $this->actingAs(User::factory()->withRole(UserRole::Qa)->create(), 'web');

        $this->getJson('/api/v1/user')->assertUnauthorized();
        $this->assertGuest('web');
    }

    public function test_code_from_an_authenticator_app_signs_in_only_once(): void
    {
        $member = $this->memberWithApp();
        $code = (new Google2FA)->getCurrentOtp($member->two_factor_secret);

        $this->enterPassword($member, 'app');
        $this->postJson('/api/v1/two-factor-challenge', ['code' => $code])->assertOk();
        $this->assertAuthenticatedAs($member, 'web');
        $this->deleteJson('/api/v1/session')->assertNoContent();

        $this->enterPassword($member, 'app');
        $this->postJson('/api/v1/two-factor-challenge', ['code' => $code])->assertUnprocessable();
        $this->assertGuest('web');
        Notification::assertNothingSent();
    }

    public function test_person_without_their_phone_gets_a_code_by_email(): void
    {
        $member = $this->memberWithApp();
        $this->enterPassword($member, 'app');

        $this->putJson('/api/v1/two-factor-challenge', ['email' => true])
            ->assertOk()
            ->assertExactJson(['two_factor' => 'email']);
        $this->postJson('/api/v1/two-factor-challenge', ['code' => $this->codeFor($member)])->assertOk();

        $this->assertAuthenticatedAs($member, 'web');
        $this->assertSame(TwoFactorMethod::App, $member->fresh()->two_factor_method);
    }

    public function test_code_is_sent_to_the_persons_telegram_chat(): void
    {
        config(['services.telegram' => ['bot_token' => 'secret', 'bot_username' => 'toolbox_bot']]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
        $member = User::factory()->withTwoFactor(TwoFactorMethod::Telegram)->create(['telegram_chat_id' => '42']);

        $this->enterPassword($member, 'telegram');

        Notification::assertSentTo(
            $member,
            TwoFactorCodeNotification::class,
            fn (TwoFactorCodeNotification $notification, array $channels): bool => $channels === [TelegramChannel::class],
        );
        $this->app->make(TelegramChannel::class)->send($member, Notification::sent($member, TwoFactorCodeNotification::class)->sole());
        $sent = Http::recorded()->sole()[0];
        $this->assertSame('https://api.telegram.org/botsecret/sendMessage', $sent->url());
        $this->assertSame('42', $sent['chat_id']);
        $this->postJson('/api/v1/two-factor-challenge', ['code' => substr($sent['text'], 0, 6)])->assertOk();
    }

    public function test_code_is_emailed_when_the_telegram_bot_is_no_longer_set_up(): void
    {
        config(['services.telegram' => ['bot_token' => null, 'bot_username' => null]]);
        $member = User::factory()->withTwoFactor(TwoFactorMethod::Telegram)->create(['telegram_chat_id' => '42']);

        $this->enterPassword($member, 'email');

        Notification::assertSentTo($member, TwoFactorCodeNotification::class);
    }

    private function memberWithApp(): User
    {
        return User::factory()->withTwoFactor(TwoFactorMethod::App)->create(['two_factor_secret' => (new Google2FA)->generateSecretKey()]);
    }

    private function enterPassword(User $user, string $method = 'email'): void
    {
        $this->postJson('/api/v1/session', ['email' => $user->email, 'password' => 'password'])
            ->assertAccepted()
            ->assertExactJson(['two_factor' => $method]);
    }

    private function codeFor(User $user): string
    {
        return Notification::sent($user, TwoFactorCodeNotification::class)->last()->code;
    }

    private function wrongCodeFor(User $user): string
    {
        return $this->codeFor($user) === '000000' ? '111111' : '000000';
    }
}
