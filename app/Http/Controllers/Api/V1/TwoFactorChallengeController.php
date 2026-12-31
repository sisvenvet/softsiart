<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TwoFactorMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TwoFactorCodeRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\TwoFactorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The second step of signing in, after the password.
 */
class TwoFactorChallengeController extends Controller
{
    public function __construct(private TwoFactorCode $twoFactorCode) {}

    /**
     * Check the code and sign in.
     */
    public function store(TwoFactorCodeRequest $request): UserResource
    {
        $user = $this->pendingUser($request);

        $this->twoFactorCode->verify($request->session(), $user, $request->validated('code'));

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return new UserResource($user);
    }

    /**
     * Send a new code, by email if the person asks for that. The previous one stops working.
     */
    public function update(Request $request): JsonResponse
    {
        $method = $this->twoFactorCode->send(
            $request->session(),
            $this->pendingUser($request),
            $request->boolean('email') ? TwoFactorMethod::Email : null,
        );

        return response()->json(['two_factor' => $method->value]);
    }

    private function pendingUser(Request $request): User
    {
        return $this->twoFactorCode->pendingUser($request->session())
            ?? abort(401, 'Your sign-in has expired. Enter your password again.');
    }
}
