<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

class CurrentUserController extends Controller
{
    /**
     * Show the signed-in user, including users still waiting for a role.
     */
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
