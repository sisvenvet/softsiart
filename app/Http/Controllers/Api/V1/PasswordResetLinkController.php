<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PasswordResetLinkRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class PasswordResetLinkController extends Controller
{
    /**
     * Email a password reset link.
     *
     * An unknown email gets an error, so people notice a mistyped address.
     *
     * @throws ValidationException
     */
    public function store(PasswordResetLinkRequest $request): Response
    {
        $status = Password::sendResetLink($request->validated());

        if ($status === Password::INVALID_USER) {
            throw ValidationException::withMessages([
                'email' => 'There is no account with this email.',
            ]);
        }

        return response()->noContent();
    }
}
