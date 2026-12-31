<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TwoFactorMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BeginTwoFactorRequest;
use App\Http\Requests\Api\V1\FinishTwoFactorRequest;
use App\Http\Resources\UserResource;
use App\Services\TwoFactorSetup;
use Illuminate\Http\JsonResponse;

/**
 * Lets people choose how they get their sign-in codes. Codes can't be turned off.
 */
class UserTwoFactorController extends Controller
{
    public function __construct(private TwoFactorSetup $twoFactorSetup) {}

    /**
     * List the methods to choose from.
     */
    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->twoFactorSetup->availableMethods()]);
    }

    /**
     * Start changing to a method. The next step saves it.
     */
    public function store(BeginTwoFactorRequest $request): JsonResponse
    {
        $method = $request->enum('method', TwoFactorMethod::class);

        return response()->json(['data' => $this->twoFactorSetup->begin($request->session(), $request->user(), $method)]);
    }

    /**
     * Save the method once it works.
     */
    public function update(FinishTwoFactorRequest $request): UserResource
    {
        $this->twoFactorSetup->finish($request->session(), $request->user(), $request->validated('code'));

        return new UserResource($request->user());
    }
}
