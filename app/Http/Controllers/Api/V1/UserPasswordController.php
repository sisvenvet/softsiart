<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UserPasswordRequest;
use Illuminate\Http\Response;

class UserPasswordController extends Controller
{
    /**
     * Change the signed-in user's password. Sanctum then ends their other sessions.
     */
    public function update(UserPasswordRequest $request): Response
    {
        $request->user()->update(['password' => $request->validated('password')]);

        return response()->noContent();
    }
}
