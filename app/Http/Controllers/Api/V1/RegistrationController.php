<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RegistrationRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;

class RegistrationController extends Controller
{
    /**
     * Create an account and sign in. The account has no access until an owner assigns a role.
     */
    public function store(RegistrationRequest $request): UserResource
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password']));

        event(new Registered($user));

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return new UserResource($user);
    }
}
