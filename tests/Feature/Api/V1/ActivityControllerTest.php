<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ActivityAction;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_who_did_what_newest_first(): void
    {
        $owner = User::factory()->owner()->create();
        $member = User::factory()->withRole(UserRole::Backend)->create(['name' => 'Sam']);

        $toolId = $this->actingAs($member)->postJson('/api/v1/tools', [
            'name' => 'Copilot',
            'type' => 'tool',
            'url' => 'https://example.com/copilot',
            'description' => 'Suggests code.',
            'category_ids' => [Category::factory()->create()->id],
        ])->json('data.id');
        $this->patchJson("/api/v1/tools/{$toolId}", ['name' => 'Copilot 2'])->assertOk();
        $this->deleteJson("/api/v1/tools/{$toolId}")->assertNoContent();
        $this->actingAs($owner)->putJson("/api/v1/users/{$member->id}/role", ['role' => 'qa'])->assertOk();

        $this->getJson('/api/v1/admin/activities')
            ->assertOk()
            ->assertJsonPath('data.*.action', ['role_changed', 'tool_deleted', 'tool_updated', 'tool_created'])
            ->assertJsonPath('data.*.subject', ['Sam', 'Copilot 2', 'Copilot 2', 'Copilot'])
            ->assertJsonPath('data.0.details', 'QA')
            ->assertJsonPath('data.0.user.id', $owner->id)
            ->assertJsonPath('data.3.user.id', $member->id);
    }

    public function test_category_changes_are_logged_with_the_old_and_new_name(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $id = $this->postJson('/api/v1/categories', ['name' => 'Code'])->json('data.id');
        $this->putJson("/api/v1/categories/{$id}", ['name' => 'Coding'])->assertOk();
        $this->deleteJson("/api/v1/categories/{$id}")->assertNoContent();

        $this->assertDatabaseHas('activities', ['action' => 'category_created', 'subject' => 'Code']);
        $this->assertDatabaseHas('activities', ['action' => 'category_renamed', 'subject' => 'Code', 'details' => 'Coding']);
        $this->assertDatabaseHas('activities', ['action' => 'category_deleted', 'subject' => 'Coding']);
    }

    public function test_entry_is_kept_when_the_person_is_deleted(): void
    {
        $member = User::factory()->owner()->create();
        $this->actingAs($member)->postJson('/api/v1/categories', ['name' => 'Coding'])->assertCreated();
        $member->delete();

        $this->actingAs(User::factory()->owner()->create())
            ->getJson('/api/v1/admin/activities')
            ->assertOk()
            ->assertJsonPath('data.0.subject', 'Coding')
            ->assertJsonPath('data.0.user', null);
    }

    public function test_log_is_filtered_by_action(): void
    {
        $owner = User::factory()->owner()->create();
        Activity::record($owner, ActivityAction::AccountDeleted, 'Sam', details: 'QA', email: 'sam@example.com');
        Activity::record($owner, ActivityAction::CategoryCreated, 'Coding');

        $this->actingAs($owner)
            ->getJson('/api/v1/admin/activities?action=account_deleted')
            ->assertOk()
            ->assertJsonPath('data.*.subject', ['Sam'])
            ->assertJsonPath('data.0.email', 'sam@example.com');
        $this->getJson('/api/v1/admin/activities?action=unknown')
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('action');
    }

    public function test_email_of_a_deleted_account_can_be_registered_again(): void
    {
        Activity::record(User::factory()->owner()->create(), ActivityAction::AccountDeleted, 'Sam', email: 'sam@example.com');

        $this->postJson('/api/v1/registration', [
            'name' => 'Sam',
            'email' => 'sam@example.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'sam@example.com']);
    }

    public function test_returns_403_when_a_member_opens_the_log(): void
    {
        $this->actingAs(User::factory()->withRole(UserRole::Backend)->create())
            ->getJson('/api/v1/admin/activities')
            ->assertForbidden();
    }
}
