<?php

namespace App\Services;

use App\Enums\TwoFactorMethod;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Changes a person's two-factor method, but only after the person has shown that it works for them.
 */
class TwoFactorSetup
{
    private const string SETUP = 'two_factor.setup';

    public function __construct(
        private TwoFactorCode $twoFactorCode,
        private AuthenticatorApp $authenticatorApp,
        private TelegramBot $telegramBot,
        private QrCode $qrCode,
    ) {}

    /**
     * @return list<TwoFactorMethod>
     */
    public function availableMethods(): array
    {
        return array_values(array_filter(
            TwoFactorMethod::cases(),
            fn (TwoFactorMethod $method): bool => $method !== TwoFactorMethod::Telegram || $this->telegramBot->isConfigured(),
        ));
    }

    /**
     * Start using a method and return what the person needs to finish.
     *
     * @return array{method: string, secret?: string, qr_code?: string, telegram_url?: string}
     */
    public function begin(Session $session, User $user, TwoFactorMethod $method): array
    {
        $key = null;
        $details = [];

        if ($method === TwoFactorMethod::Email) {
            $this->twoFactorCode->send($session, $user, TwoFactorMethod::Email);
        } elseif ($method === TwoFactorMethod::App) {
            $key = $this->authenticatorApp->generateSecret();
            $details = ['secret' => $key, 'qr_code' => $this->authenticatorApp->qrCode($user, $key)];
        } else {
            $key = Str::random(32);
            $url = $this->telegramBot->linkFor($key);
            $details = ['telegram_url' => $url, 'qr_code' => $this->qrCode->imageFor($url)];
        }

        $session->put(self::SETUP, ['method' => $method->value, 'key' => $key]);

        return ['method' => $method->value, ...$details];
    }

    /**
     * Finish what begin() started. Telegram needs no code, because pressing Start already proves the chat.
     *
     * @throws ValidationException
     */
    public function finish(Session $session, User $user, ?string $code): void
    {
        $setup = $session->get(self::SETUP) ?? $this->fail('Start again by choosing a method.');
        $method = TwoFactorMethod::from($setup['method']);

        if ($method !== TwoFactorMethod::Telegram && $code === null) {
            $this->fail('Enter the code.');
        }

        $attributes = match ($method) {
            TwoFactorMethod::Email => $this->confirmEmail($session, $user, $code),
            TwoFactorMethod::App => [
                'two_factor_secret' => $setup['key'],
                'two_factor_last_step' => $this->authenticatorApp->stepOf($setup['key'], $code)
                    ?? $this->fail('This code is wrong. Check that the time on your phone is set automatically.'),
            ],
            TwoFactorMethod::Telegram => [
                'telegram_chat_id' => $this->telegramBot->chatIdFor($setup['key'])
                    ?? $this->fail('Open the link and press Start in Telegram first.'),
            ],
        };

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_last_step' => null,
            'telegram_chat_id' => null,
            ...$attributes,
            'two_factor_method' => $method,
        ])->save();
        $session->forget(self::SETUP);
        $this->twoFactorCode->markPassed($session, $user);
    }

    /**
     * @return array<string, mixed>
     */
    private function confirmEmail(Session $session, User $user, string $code): array
    {
        $this->twoFactorCode->verify($session, $user, $code);

        return [];
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['code' => $message]);
    }
}
