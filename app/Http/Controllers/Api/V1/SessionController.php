<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\TwoFactorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class SessionController extends Controller
{
    /**
     * Check the password and ask for a code, which finishes signing in.
     */
    public function store(LoginRequest $request, TwoFactorCode $twoFactorCode): JsonResponse
    {
        $method = $twoFactorCode->send($request->session(), $request->authenticate());

        return response()->json(['two_factor' => $method->value], 202);
    }

    /**
     * Sign out.
     */
    public function destroy(Request $request): Response
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
