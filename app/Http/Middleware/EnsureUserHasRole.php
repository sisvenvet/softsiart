<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Let in people with one of the given roles or, if none are given, with any role.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $request->user()?->role;
        $allowed = array_map(UserRole::from(...), $roles) ?: UserRole::cases();

        abort_unless(in_array($role, $allowed, true), 403, 'Your role does not have access to this.');

        return $next($request);
    }
}
