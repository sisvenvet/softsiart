<?php

namespace Tests\Feature\Api\V1;

use App\Enums\TwoFactorMethod;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use App\Services\TelegramBot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use RuntimeException;
use Tests\TestCase;

class UserTwoFactorControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['sanctum.stateful' => ['localhost:3000']]);
        $this->withHeader('Origin', 'http://localhost:3000');
        Notification::fake();
    }

    public function test_member_chooses_codes_by_email_and_stays_signed_in(): void
    {
        $member = $this->signIn();

        $this->begin('email')->assertExactJson(['data' => ['method' => 'email']]);
        $this->assertNull($member->fresh()->two_factor_method);
        $code = Notification::sent($member, TwoFactorCodeNotification::class)->sole()->code;
        $this->putJson('/api/v1/user/two-factor', ['code' => $code])->assertOk()->assertJsonPath('data.two_factor', 'email');

        $this->assertSame(TwoFactorMethod::Email, $member->fresh()->two_factor_method);
        $this->getJson('/api/v1/user')->assertOk();
    }

    public function test_member_chooses_an_authenticator_app_and_its_secret_is_stored_encrypted(): void
    {
        $member = $this->signIn();

        $secret = $this->begin('app')->json('data.secret');
        $this->putJson('/api/v1/user/two-factor', ['code' => '000'])->assertUnprocessable();
        $this->assertNull($member->fresh()->two_factor_method);
        $this->putJson('/api/v1/user/two-factor', ['code' => (new Google2FA)->getCurrentOtp($secret)])
            ->assertOk()
            ->assertJsonPath('data.two_factor', 'app')
            ->assertJsonMissing(['two_factor_secret' => $secret]);

        $this->assertSame($secret, $member->fresh()->two_factor_secret);
        $this->assertDatabaseMissing('users', ['two_factor_secret' => $secret]);
        $this->getJson('/api/v1/user')->assertOk();
    }

    public function test_member_chooses_telegram_after_pressing_start(): void
    {
        config(['services.telegram' => ['bot_token' => 'secret', 'bot_username' => 'toolbox_bot']]);
        $member = $this->signIn();
        $setup = $this->begin('telegram');
        $url = $setup->json('data.telegram_url');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $setup->json('data.qr_code'));
        $this->assertStringStartsWith('https://t.me/toolbox_bot?start=', $url);
        $start = fn (string $token, int $id): array => [
            'update_id' => $id,
            'message' => ['chat' => ['id' => $id, 'type' => 'private'], 'text' => "/start {$token}"],
        ];
        Http::fakeSequence('api.telegram.org/*')
            ->push(['ok' => true, 'result' => [$start(str_repeat('x', 32), 7)]])
            ->push(['ok' => true, 'result' => [$start(Str::after($url, 'start='), 42)]]);

        $this->putJson('/api/v1/user/two-factor')
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['code' => 'Open the link and press Start in Telegram first.']);
        $this->putJson('/api/v1/user/two-factor')->assertOk()->assertJsonPath('data.two_factor', 'telegram');

        $this->assertSame('42', $member->fresh()->telegram_chat_id);
        $this->assertSame(8, Http::recorded()->last()[0]['offset']);
    }

    public function test_telegram_is_offered_only_when_the_bot_is_set_up(): void
    {
        config(['services.telegram' => ['bot_token' => null, 'bot_username' => null]]);
        $this->signIn();

        $this->getJson('/api/v1/user/two-factor')->assertExactJson(['data' => ['email', 'app']]);
        $this->postJson('/api/v1/user/two-factor', ['method' => 'telegram', 'password' => 'password'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('method');

        config(['services.telegram' => ['bot_token' => 'secret', 'bot_username' => 'toolbox_bot']]);
        $this->getJson('/api/v1/user/two-factor')->assertExactJson(['data' => ['email', 'app', 'telegram']]);
    }

    public function test_bot_token_is_not_revealed_when_telegram_is_unreachable(): void
    {
        config(['services.telegram' => ['bot_token' => 'secret', 'bot_username' => 'toolbox_bot']]);
        Http::fake(['api.telegram.org/*' => Http::failedConnection('Could not resolve https://api.telegram.org/botsecret/')]);

        try {
            $this->app->make(TelegramBot::class)->send('42', 'Hello');
            $this->fail('No exception was thrown.');
        } catch (RuntimeException $exception) {
            $this->assertStringNotContainsString('secret', (string) $exception);
        }
    }

    public function test_returns_422_when_choosing_a_method_with_a_wrong_password(): void
    {
        $this->signIn();

        $this->postJson('/api/v1/user/two-factor', ['method' => 'app', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('password');
        $this->putJson('/api/v1/user/two-factor', ['code' => '123456'])->assertUnprocessable();
    }

    public function test_owner_switches_to_an_authenticator_app(): void
    {
        $owner = User::factory()->owner()->create();
        $this->withSession(['two_factor.passed' => $owner->id])->actingAs($owner, 'web');

        $secret = $this->begin('app')->json('data.secret');
        $this->putJson('/api/v1/user/two-factor', ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertOk();

        $this->assertSame(TwoFactorMethod::App, $owner->fresh()->twoFactorMethod());
    }

    private function signIn(): User
    {
        $member = User::factory()->withRole(UserRole::Qa)->create();
        $this->withSession(['two_factor.passed' => $member->id])->actingAs($member, 'web');

        return $member;
    }

    private function begin(string $method): TestResponse
    {
        return $this->postJson('/api/v1/user/two-factor', ['method' => $method, 'password' => 'password'])->assertOk();
    }
}
