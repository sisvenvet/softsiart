<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PasswordResetLinkRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;

class PasswordResetLinkController extends Controller
{
    /**
     * Email a password reset link.
     *
     * The response is always the same, so it does not reveal who has an account.
     */
    public function store(PasswordResetLinkRequest $request): Response
    {
        Password::sendResetLink($request->validated());

        return response()->noContent();
    }
}
