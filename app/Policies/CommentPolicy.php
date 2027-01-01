<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function delete(User $user, Comment $comment): bool
    {
        return $user->isOwner() || ($user->isMember() && $comment->user_id === $user->id);
    }
}
