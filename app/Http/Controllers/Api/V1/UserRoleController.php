<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;

class UserRoleController extends Controller
{
    /**
     * Assign a role to a user, or remove their access with a null role.
     */
    public function update(UserRoleRequest $request, User $user): UserResource
    {
        $user->forceFill(['role' => $request->validated('role')])->save();

        return new UserResource($user);
    }
}
