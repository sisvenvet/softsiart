<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    /**
     * Owners cannot change their own role, so they cannot lock themselves out by mistake.
     */
    public function updateRole(User $user, User $target): bool
    {
        return $user->isOwner() && ! $user->is($target);
    }
}
