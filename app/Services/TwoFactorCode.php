<?php

namespace App\Services;

use App\Enums\TwoFactorMethod;
use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * The second step of signing in. Codes sent by email or Telegram only work in the session that asked for them.
 */
class TwoFactorCode
{
    public const int MINUTES = 10;

    private const int MAX_CODES = 5;

    private const int MAX_ATTEMPTS = 5;

    private const string PENDING = 'two_factor.pending';

    private const string PASSED = 'two_factor.passed';

    public function __construct(private AuthenticatorApp $authenticatorApp, private TelegramBot $telegramBot) {}

    /**
     * Ask for a code, and send one unless it comes from an authenticator app.
     *
     * @param  TwoFactorMethod|null  $method  Instead of the person's own method, for example email when they lost their phone.
     */
    public function send(Session $session, User $user, ?TwoFactorMethod $method = null): TwoFactorMethod
    {
        $method ??= $user->twoFactorMethod();

        if ($method === TwoFactorMethod::Telegram && ! ($user->telegram_chat_id && $this->telegramBot->isConfigured())) {
            $method = TwoFactorMethod::Email;
        }

        if ($method === TwoFactorMethod::App) {
            $session->put(self::PENDING, ['user_id' => $user->id, 'method' => $method->value]);

            return $method;
        }

        $this->limit("two-factor-send:{$user->id}", self::MAX_CODES, 'Too many codes were sent.');

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        $session->put(self::PENDING, [
            'user_id' => $user->id,
            'method' => $method->value,
            'hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::MINUTES)->getTimestamp(),
        ]);

        $user->notify(new TwoFactorCodeNotification($code, $method));

        return $method;
    }

    /**
     * The person who gave the right password but still has to enter a code.
     */
    public function pendingUser(Session $session): ?User
    {
        $pending = $session->get(self::PENDING);

        return $pending ? User::find($pending['user_id']) : null;
    }

    /**
     * Attempts are counted per person, so starting again doesn't give extra guesses.
     *
     * @throws ValidationException
     */
    public function verify(Session $session, User $user, string $code): void
    {
        $this->limit("two-factor-verify:{$user->id}", self::MAX_ATTEMPTS, 'Too many wrong codes.');

        if (! $this->isValid($session->get(self::PENDING), $user, $code)) {
            throw ValidationException::withMessages(['code' => 'This code is wrong or has expired.']);
        }

        RateLimiter::clear("two-factor-send:{$user->id}");
        RateLimiter::clear("two-factor-verify:{$user->id}");

        $session->forget(self::PENDING);
        $this->markPassed($session, $user);
    }

    public function markPassed(Session $session, User $user): void
    {
        $session->put(self::PASSED, $user->id);
    }

    public function hasPassed(Session $session, User $user): bool
    {
        return $session->get(self::PASSED) === $user->id;
    }

    /**
     * @param  array{user_id: int, method: string, hash?: string, expires_at?: int}|null  $pending
     */
    private function isValid(?array $pending, User $user, string $code): bool
    {
        if ($pending === null || $pending['user_id'] !== $user->id) {
            return false;
        }

        if ($pending['method'] === TwoFactorMethod::App->value) {
            return $this->authenticatorApp->accept($user, $code);
        }

        return $pending['expires_at'] > now()->getTimestamp() && Hash::check($code, $pending['hash']);
    }

    private function limit(string $key, int $max, string $message): void
    {
        // Counting first keeps simultaneous requests within the limit too.
        if (RateLimiter::increment($key, self::MINUTES * 60) > $max) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            abort(429, "{$message} Try again in {$minutes} min.");
        }
    }
}
