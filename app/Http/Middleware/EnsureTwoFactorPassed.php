<?php

namespace App\Http\Middleware;

use App\Services\TwoFactorCode;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorPassed
{
    public function __construct(private TwoFactorCode $twoFactorCode) {}

    /**
     * End sessions that began without a code, for example before codes were required.
     * People only sign in through a session, so requests without one have nothing to check.
     *
     * @param  Closure(Request): (Response)  $next
     *
     * @throws AuthenticationException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($request->hasSession() && $user !== null && ! $this->twoFactorCode->hasPassed($request->session(), $user)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw new AuthenticationException('Sign in again with a code.');
        }

        return $next($request);
    }
}
