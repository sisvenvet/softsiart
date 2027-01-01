<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DeleteAccountRequest;
use App\Http\Requests\Api\V1\ProfileUpdateRequest;
use App\Http\Resources\UserResource;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CurrentUserController extends Controller
{
    /**
     * Show the signed-in user, including users still waiting for a role.
     */
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * Update the signed-in user's name. Only owners can change an email address.
     */
    public function update(ProfileUpdateRequest $request): UserResource
    {
        $user = $request->user();
        $user->update($request->validated());

        return new UserResource($user);
    }

    /**
     * Delete the signed-in user's account. The tools they shared are kept,
     * and owners still see the person's name, email and role in the activity log.
     */
    public function destroy(DeleteAccountRequest $request): Response
    {
        $user = $request->user();

        Auth::guard('web')->logout();

        DB::transaction(function () use ($user): void {
            Activity::record(
                $user,
                ActivityAction::AccountDeleted,
                $user->name,
                details: $user->role?->label() ?? 'No access',
                email: $user->email,
            );
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
