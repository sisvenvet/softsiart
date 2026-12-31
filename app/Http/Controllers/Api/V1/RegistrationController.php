<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RegistrationRequest;
use App\Models\User;
use App\Services\TwoFactorCode;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;

class RegistrationController extends Controller
{
    /**
     * Create an account and email a code, which finishes signing in. The account has no access until an owner assigns a role.
     */
    public function store(RegistrationRequest $request, TwoFactorCode $twoFactorCode): JsonResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password']));

        event(new Registered($user));

        $method = $twoFactorCode->send($request->session(), $user);

        return response()->json(['two_factor' => $method->value], 201);
    }
}
