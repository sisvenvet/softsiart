<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\Comment;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_when_not_signed_in(): void
    {
        $tool = Tool::factory()->create();

        $this->getJson("/api/v1/tools/{$tool->id}/comments")->assertUnauthorized();
    }

    public function test_returns_403_when_user_has_no_role(): void
    {
        $user = User::factory()->create();
        $comment = Comment::factory()->for($user)->create();
        $url = "/api/v1/tools/{$comment->tool_id}/comments";

        $this->actingAs($user)->getJson($url)->assertForbidden();
        $this->actingAs($user)->postJson($url, ['body' => 'Hello'])->assertForbidden();
        $this->actingAs($user)->deleteJson("{$url}/{$comment->id}")->assertForbidden();

        $this->assertDatabaseCount('comments', 1);
    }

    public function test_returns_403_for_a_tool_that_is_not_approved(): void
    {
        $member = $this->member();
        $own = Tool::factory()->pending()->for($member, 'creator')->create();
        $other = Tool::factory()->pending()->create();

        $this->actingAs($member)->postJson("/api/v1/tools/{$own->id}/comments", ['body' => 'Hello'])->assertForbidden();
        $this->actingAs($member)->getJson("/api/v1/tools/{$other->id}/comments")->assertForbidden();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_member_comments_under_their_own_name(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->create();

        $this->actingAs($member)
            ->postJson("/api/v1/tools/{$tool->id}/comments", ['body' => 'Works well.', 'user_id' => $tool->user_id])
            ->assertCreated()
            ->assertJsonPath('data.body', 'Works well.')
            ->assertJsonPath('data.user.id', $member->id)
            ->assertJsonPath('data.can.delete', true);

        $comment = $tool->comments()->sole();
        $this->assertSame($member->id, $comment->user_id);
        $this->assertSame('Works well.', $comment->body);
    }

    public function test_returns_422_for_an_empty_or_too_long_comment(): void
    {
        $tool = Tool::factory()->create();
        $member = $this->member();

        $this->actingAs($member)
            ->postJson("/api/v1/tools/{$tool->id}/comments", ['body' => '  '])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['body' => 'Write a comment first.']);
        $this->actingAs($member)
            ->postJson("/api/v1/tools/{$tool->id}/comments", ['body' => str_repeat('a', 2001)])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('body');

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_lists_comments_of_the_tool_newest_first_without_exposing_emails(): void
    {
        $tool = Tool::factory()->create();
        $older = Comment::factory()->for($tool)->create(['created_at' => now()->subDay()]);
        $newer = Comment::factory()->for($tool)->create();
        Comment::factory()->create();

        $this->actingAs($this->member())
            ->getJson("/api/v1/tools/{$tool->id}/comments")
            ->assertOk()
            ->assertJsonPath('data.*.id', [$newer->id, $older->id])
            ->assertJsonPath('data.0.user.name', $newer->user->name)
            ->assertJsonPath('data.0.can.delete', false)
            ->assertJsonMissingPath('data.0.user.email');
    }

    public function test_author_deletes_their_comment_but_not_those_of_others(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->create();
        $own = Comment::factory()->for($tool)->for($member)->create();
        $other = Comment::factory()->for($tool)->create();

        $this->actingAs($member)->deleteJson("/api/v1/tools/{$tool->id}/comments/{$own->id}")->assertNoContent();
        $this->actingAs($member)->deleteJson("/api/v1/tools/{$tool->id}/comments/{$other->id}")->assertForbidden();

        $this->assertModelMissing($own);
        $this->assertModelExists($other);
    }

    public function test_returns_404_when_the_comment_belongs_to_another_tool(): void
    {
        $comment = Comment::factory()->create();
        $tool = Tool::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->deleteJson("/api/v1/tools/{$tool->id}/comments/{$comment->id}")
            ->assertNotFound();

        $this->assertModelExists($comment);
    }

    private function member(): User
    {
        return User::factory()->withRole(UserRole::Backend)->create();
    }
}
