<?php

namespace App\Policies;

use App\Models\Tool;
use App\Models\User;

class ToolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMember();
    }

    public function view(User $user, Tool $tool): bool
    {
        return $user->isMember();
    }

    public function create(User $user): bool
    {
        return $user->isMember();
    }

    public function recommend(User $user, Tool $tool): bool
    {
        return $user->isMember();
    }

    public function update(User $user, Tool $tool): bool
    {
        return $user->isOwner() || ($user->isMember() && $tool->user_id === $user->id);
    }

    public function delete(User $user, Tool $tool): bool
    {
        return $this->update($user, $tool);
    }
}
