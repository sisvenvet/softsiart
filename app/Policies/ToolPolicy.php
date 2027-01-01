<?php

namespace App\Policies;

use App\Enums\ToolStatus;
use App\Models\Tool;
use App\Models\User;

class ToolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMember();
    }

    /**
     * Until a tool is approved, only its creator and owners see it.
     */
    public function view(User $user, Tool $tool): bool
    {
        return $user->isMember() && ($tool->status === ToolStatus::Approved || $this->update($user, $tool));
    }

    public function create(User $user): bool
    {
        return $user->isMember();
    }

    public function recommend(User $user, Tool $tool): bool
    {
        return $user->isMember() && $tool->status === ToolStatus::Approved;
    }

    public function rate(User $user, Tool $tool): bool
    {
        return $this->recommend($user, $tool);
    }

    public function comment(User $user, Tool $tool): bool
    {
        return $this->recommend($user, $tool);
    }

    public function review(User $user, Tool $tool): bool
    {
        return $user->isOwner();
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
