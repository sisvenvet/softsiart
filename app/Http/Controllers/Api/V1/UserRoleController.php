<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserRoleController extends Controller
{
    /**
     * Assign a role to a user, or remove their access with a null role.
     */
    public function update(UserRoleRequest $request, User $user): UserResource
    {
        DB::transaction(function () use ($request, $user): void {
            $user->forceFill(['role' => $request->validated('role')])->save();

            if ($user->wasChanged('role')) {
                Activity::record($request->user(), ActivityAction::RoleChanged, $user->name, details: $user->role?->label() ?? 'No access');
            }
        });

        return new UserResource($user);
    }
}
