<?php

namespace Tests\Feature\Policies;

use App\Enums\UserRole;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_author_and_owners_delete_a_comment(): void
    {
        $author = User::factory()->withRole(UserRole::Qa)->create();
        $comment = Comment::factory()->for($author)->create();

        $this->assertTrue($author->can('delete', $comment));
        $this->assertTrue(User::factory()->owner()->create()->can('delete', $comment));
        $this->assertFalse(User::factory()->withRole(UserRole::Qa)->create()->can('delete', $comment));
    }

    public function test_author_who_lost_their_role_cannot_delete_a_comment(): void
    {
        $author = User::factory()->create();
        $comment = Comment::factory()->for($author)->create();

        $this->assertFalse($author->can('delete', $comment));
    }
}
