<?php

namespace App\Policies;

use App\Models\User;

class TagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMember();
    }
}
