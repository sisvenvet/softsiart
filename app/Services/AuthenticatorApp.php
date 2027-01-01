<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use PragmaRX\Google2FA\Google2FA;

/**
 * Codes from Google Authenticator and similar apps, which change every 30 seconds.
 */
class AuthenticatorApp
{
    private const string ISSUER = 'AI toolbox';

    public function __construct(private Google2FA $google2fa, private QrCode $qrCode) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    /**
     * The QR code for the app to scan, as an image address.
     */
    public function qrCode(User $user, string $secret): string
    {
        $label = rawurlencode(self::ISSUER.':'.$user->email);
        $query = http_build_query(['secret' => $secret, 'issuer' => self::ISSUER], encoding_type: PHP_QUERY_RFC3986);

        return $this->qrCode->imageFor("otpauth://totp/{$label}?{$query}");
    }

    /**
     * The 30-second step the code belongs to, or null if it is wrong or not newer than the given step.
     */
    public function stepOf(string $secret, string $code, int $after = 0): ?int
    {
        return $this->google2fa->verifyKeyNewer($secret, $code, $after) ?: null;
    }

    /**
     * Check a code and make sure that it can't be used again.
     */
    public function accept(User $user, string $code): bool
    {
        $step = $user->two_factor_secret === null
            ? null
            : $this->stepOf($user->two_factor_secret, $code, $user->two_factor_last_step ?? 0);

        // The condition lets only one of two simultaneous requests through.
        return $step !== null && User::whereKey($user->id)
            ->where(fn (Builder $query) => $query
                ->whereNull('two_factor_last_step')
                ->orWhere('two_factor_last_step', '<', $step))
            ->update(['two_factor_last_step' => $step]) === 1;
    }
}
