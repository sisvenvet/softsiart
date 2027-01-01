<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UserEmailRequest;
use App\Http\Resources\UserResource;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserEmailController extends Controller
{
    /**
     * Change someone's email address, which they sign in with. Only owners can do this.
     */
    public function update(UserEmailRequest $request, User $user): UserResource
    {
        DB::transaction(function () use ($request, $user): void {
            $oldEmail = $user->email;
            $user->fill(['email' => $request->validated('email')]);

            if ($user->isDirty('email')) {
                $user->forceFill(['email_verified_at' => null])->save();
                Activity::record($request->user(), ActivityAction::EmailChanged, $user->name, details: $user->email, email: $oldEmail);
            }
        });

        return new UserResource($user);
    }
}
