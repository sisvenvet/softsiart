<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ToolStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Role;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminToolControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_lists_tools_with_any_status_and_their_counts(): void
    {
        Tool::factory()->count(2)->create();
        Tool::factory()->pending()->create();
        Tool::factory()->rejected()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->getJson('/api/v1/admin/tools')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('counts', ['pending' => 1, 'approved' => 2, 'rejected' => 1]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function matchingFilters(): array
    {
        return [
            'status' => ['status=pending'],
            'category' => ['category=coding'],
            'role' => ['role=analyst'],
            'everything combined' => ['status=pending&category=coding&role=analyst'],
        ];
    }

    #[DataProvider('matchingFilters')]
    public function test_filters_tools(string $query): void
    {
        $match = Tool::factory()
            ->pending()
            ->hasAttached(Category::factory()->create(['name' => 'Coding']))
            ->hasAttached(Role::factory()->create(['name' => 'Analyst']))
            ->create();
        Tool::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->getJson("/api/v1/admin/tools?{$query}")
            ->assertOk()
            ->assertJsonPath('data.*.id', [$match->id]);
    }

    public function test_approving_a_tool_shows_it_to_everyone_and_updates_the_cached_counts(): void
    {
        $category = Category::factory()->create();
        $tool = Tool::factory()->pending()->hasAttached($category)->create();
        $owner = User::factory()->owner()->create();
        $member = User::factory()->withRole(UserRole::Qa)->create();
        $this->actingAs($member)->getJson('/api/v1/categories')->assertJsonPath('data.0.tools_count', 0);

        $this->actingAs($owner)
            ->putJson("/api/v1/admin/tools/{$tool->id}/status", ['status' => 'approved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->assertSame(ToolStatus::Approved, $tool->fresh()->status);
        $this->actingAs($member)->getJson("/api/v1/tools/{$tool->id}")->assertOk();
        $this->actingAs($member)->getJson('/api/v1/categories')->assertJsonPath('data.0.tools_count', 1);
        $this->assertDatabaseHas('activities', ['user_id' => $owner->id, 'tool_id' => $tool->id, 'action' => 'tool_approved']);
    }

    public function test_rejecting_an_approved_tool_hides_it(): void
    {
        $tool = Tool::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->putJson("/api/v1/admin/tools/{$tool->id}/status", ['status' => 'rejected'])
            ->assertOk();

        $this->actingAs(User::factory()->withRole(UserRole::Qa)->create())
            ->getJson("/api/v1/tools/{$tool->id}")
            ->assertForbidden();
    }

    public function test_returns_422_when_setting_a_tool_back_to_pending(): void
    {
        $tool = Tool::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->putJson("/api/v1/admin/tools/{$tool->id}/status", ['status' => 'pending'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('status');
    }

    public function test_returns_403_when_a_member_approves_their_own_tool(): void
    {
        $member = User::factory()->withRole(UserRole::Backend)->create();
        $tool = Tool::factory()->pending()->for($member, 'creator')->create();

        $this->actingAs($member)->getJson('/api/v1/admin/tools')->assertForbidden();
        $this->actingAs($member)
            ->putJson("/api/v1/admin/tools/{$tool->id}/status", ['status' => 'approved'])
            ->assertForbidden();

        $this->assertSame(ToolStatus::Pending, $tool->fresh()->status);
    }
}
