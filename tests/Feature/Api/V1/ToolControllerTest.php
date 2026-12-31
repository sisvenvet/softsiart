<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ToolType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Role;
use App\Models\Tag;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ToolControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_when_not_signed_in(): void
    {
        $this->get('/api/v1/tools')->assertUnauthorized();
    }

    public function test_returns_403_when_user_has_no_role(): void
    {
        $user = User::factory()->create();
        $tool = Tool::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/tools')->assertForbidden();
        $this->actingAs($user)->getJson("/api/v1/tools/{$tool->id}")->assertForbidden();
        $this->actingAs($user)->postJson('/api/v1/tools', $this->payload())->assertForbidden();
        $this->assertDatabaseCount('tools', 1);
    }

    public function test_lists_tools_newest_first_without_exposing_creator_email(): void
    {
        $older = Tool::factory()->create(['created_at' => now()->subDay()]);
        $newer = Tool::factory()->create(['created_at' => now()]);

        $this->actingAs($this->member())
            ->getJson('/api/v1/tools')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$newer->id, $older->id])
            ->assertJsonPath('data.0.creator.name', $newer->creator->name)
            ->assertJsonMissingPath('data.0.creator.email');
    }

    public function test_sorts_tools_by_name(): void
    {
        Tool::factory()->count(2)->sequence(['name' => 'Zeta'], ['name' => 'Alpha'])->create();

        $this->actingAs($this->member())
            ->getJson('/api/v1/tools?sort=name')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Alpha', 'Zeta']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function matchingFilters(): array
    {
        return [
            'name' => ['search=copilot'],
            'description' => ['search=autocomplete'],
            'type' => ['type=library'],
            'category' => ['category=coding'],
            'role' => ['role=analyst'],
            'tag' => ['tag=chat'],
            'everything combined' => ['search=copilot&type=library&category=coding&role=analyst&tag=chat'],
        ];
    }

    #[DataProvider('matchingFilters')]
    public function test_filters_tools(string $query): void
    {
        $match = Tool::factory()
            ->hasAttached(Category::factory()->create(['name' => 'Coding']))
            ->hasAttached(Role::factory()->create(['name' => 'Analyst']))
            ->hasAttached(Tag::factory()->create(['name' => 'chat']))
            ->create(['name' => 'Copilot', 'description' => 'Smart autocomplete', 'type' => ToolType::Library]);
        Tool::factory()
            ->hasAttached(Category::factory()->create(['name' => 'Design']))
            ->hasAttached(Role::factory()->create(['name' => 'Writer']))
            ->hasAttached(Tag::factory()->create(['name' => 'images']))
            ->create(['name' => 'Painter', 'description' => 'Draws images', 'type' => ToolType::Application]);

        $this->actingAs($this->member())
            ->getJson("/api/v1/tools?{$query}")
            ->assertOk()
            ->assertJsonPath('data.*.id', [$match->id]);
    }

    public function test_search_ignores_letter_case_in_cyrillic(): void
    {
        $tool = Tool::factory()->create(['name' => 'Дизайн помощник']);

        $this->actingAs($this->member())
            ->getJson('/api/v1/tools?search='.urlencode('дизайн'))
            ->assertOk()
            ->assertJsonPath('data.*.id', [$tool->id]);
    }

    public function test_returns_404_when_the_tool_id_is_not_a_number(): void
    {
        $this->actingAs($this->member())->getJson('/api/v1/tools/abc')->assertNotFound();
    }

    public function test_search_does_not_bypass_other_filters(): void
    {
        Tool::factory()->create(['description' => 'Smart autocomplete', 'type' => ToolType::Application]);

        $this->actingAs($this->member())
            ->getJson('/api/v1/tools?search=autocomplete&type=library')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidFilters(): array
    {
        return [
            'unknown sort column' => ['sort', 'password'],
            'unknown type' => ['type', 'unknown'],
            'page size above the limit' => ['per_page', '51'],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_returns_422_for_invalid_filters(string $field, string $value): void
    {
        $this->actingAs($this->member())
            ->getJson("/api/v1/tools?{$field}={$value}")
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($field);
    }

    public function test_member_creates_a_tool_and_becomes_its_creator(): void
    {
        $member = $this->member();
        $other = User::factory()->create();
        $payload = $this->payload(['user_id' => $other->id]);

        $response = $this->actingAs($member)->postJson('/api/v1/tools', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Copilot')
            ->assertJsonPath('data.creator.id', $member->id)
            ->assertJsonPath('data.can.update', true);
        $this->assertDatabaseHas('tools', ['name' => 'Copilot', 'user_id' => $member->id]);
        $this->assertDatabaseHas('category_tool', [
            'tool_id' => $response->json('data.id'),
            'category_id' => $payload['category_ids'][0],
        ]);
    }

    public function test_member_creates_a_tool_for_several_roles(): void
    {
        $roles = Role::factory()->count(2)->sequence(['name' => 'Analyst'], ['name' => 'Writer'])->create();

        $response = $this->actingAs($this->member())
            ->postJson('/api/v1/tools', $this->payload(['role_ids' => $roles->modelKeys()]));

        $response->assertCreated()->assertJsonPath('data.roles.*.name', ['Analyst', 'Writer']);
        $this->assertEqualsCanonicalizing(
            $roles->modelKeys(),
            Tool::findOrFail($response->json('data.id'))->roles->modelKeys(),
        );
    }

    public function test_optional_details_are_saved_and_can_be_cleared(): void
    {
        $member = $this->member();
        $details = [
            'documentation_url' => 'https://example.com/docs',
            'video_url' => 'https://example.com/video',
            'difficulty' => 'beginner',
        ];

        $id = $this->actingAs($member)
            ->postJson('/api/v1/tools', $this->payload($details))
            ->assertCreated()
            ->assertJson(['data' => $details])
            ->json('data.id');
        $this->assertDatabaseHas('tools', ['id' => $id, ...$details]);

        $cleared = array_fill_keys(array_keys($details), '');
        $this->actingAs($member)->patchJson("/api/v1/tools/{$id}", $cleared)->assertOk();
        $this->assertDatabaseHas('tools', ['id' => $id, ...array_fill_keys(array_keys($details), null)]);
    }

    public function test_tags_are_normalised_reused_and_kept_unless_given(): void
    {
        $member = $this->member();
        $existing = Tag::factory()->create(['name' => 'ai']);

        $id = $this->actingAs($member)
            ->postJson('/api/v1/tools', $this->payload(['tags' => ['AI', ' ai ', 'Чат  бот', '']]))
            ->assertCreated()
            ->assertJsonPath('data.tags.*.name', ['ai', 'чат бот'])
            ->assertJsonPath('data.tags.0.id', $existing->id)
            ->json('data.id');

        $this->patchJson("/api/v1/tools/{$id}", ['name' => 'Renamed'])->assertJsonCount(2, 'data.tags');
        $this->patchJson("/api/v1/tools/{$id}", ['tags' => []])->assertJsonCount(0, 'data.tags');
    }

    public function test_markdown_is_converted_without_unsafe_html(): void
    {
        $tool = Tool::factory()->create([
            'documentation' => "**Bold** <script>alert(1)</script>\n\n[bad](javascript:alert(1))",
            'examples' => '[Demo](https://example.com/demo)',
        ]);

        $response = $this->actingAs($this->member())->getJson("/api/v1/tools/{$tool->id}")->assertOk();

        $html = $response->json('data.documentation_html');
        $this->assertStringContainsString('<strong>Bold</strong>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('<a href="https://example.com/demo">Demo</a>', $response->json('data.examples_html'));
    }

    public function test_updating_a_tool_changes_its_roles_only_when_they_are_given(): void
    {
        $member = $this->member();
        $role = Role::factory()->create();
        $tool = Tool::factory()->for($member, 'creator')->hasAttached($role)->create();

        $this->actingAs($member)
            ->patchJson("/api/v1/tools/{$tool->id}", ['name' => 'Renamed'])
            ->assertOk()
            ->assertJsonPath('data.roles.*.id', [$role->id]);
        $this->actingAs($member)
            ->patchJson("/api/v1/tools/{$tool->id}", ['role_ids' => []])
            ->assertOk()
            ->assertJsonPath('data.roles', []);

        $this->assertDatabaseCount('role_tool', 0);
    }

    public function test_returns_422_when_required_fields_are_missing(): void
    {
        $this->actingAs($this->member())
            ->postJson('/api/v1/tools', [])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors([
                'name',
                'type',
                'url',
                'description',
                'category_ids' => 'Choose at least one category.',
            ]);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidFields(): array
    {
        return [
            'script url' => [['url' => 'javascript:alert(1)'], 'url'],
            'unknown type' => [['type' => 'unknown'], 'type'],
            'script documentation link' => [['documentation_url' => 'javascript:alert(1)'], 'documentation_url'],
            'script video link' => [['video_url' => 'javascript:alert(1)'], 'video_url'],
            'too many tags' => [['tags' => range('a', 'k')], 'tags'],
            'tag with a comma' => [['tags' => ['a,b']], 'tags.0'],
            'tag that is not text' => [['tags' => [['a']]], 'tags.0'],
            'unknown difficulty' => [['difficulty' => 'impossible'], 'difficulty'],
            'unknown category' => [['category_ids' => [999]], 'category_ids.0'],
            'unknown role' => [['role_ids' => [999]], 'role_ids.0'],
            'no categories' => [['category_ids' => []], 'category_ids'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidFields')]
    public function test_returns_422_for_invalid_fields(array $overrides, string $errorKey): void
    {
        $this->actingAs($this->member())
            ->postJson('/api/v1/tools', $this->payload($overrides))
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($errorKey);
        $this->assertDatabaseCount('tools', 0);
    }

    public function test_returns_422_when_the_url_was_already_shared(): void
    {
        $tool = Tool::factory()->create();

        $this->actingAs($this->member())
            ->postJson('/api/v1/tools', $this->payload(['url' => $tool->url]))
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['url' => 'This tool has already been shared.']);
    }

    public function test_shows_a_tool_with_its_categories(): void
    {
        $tool = Tool::factory()->hasAttached(Category::factory()->create(['name' => 'Coding']))->create();

        $this->actingAs($this->member())
            ->getJson("/api/v1/tools/{$tool->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $tool->id)
            ->assertJsonPath('data.categories.0.name', 'Coding')
            ->assertJsonPath('data.can.update', false);
    }

    public function test_put_replaces_the_tool_and_its_categories_and_may_keep_the_url(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->for($member, 'creator')->hasAttached(Category::factory())->create();
        $payload = $this->payload(['url' => $tool->url]);

        $this->actingAs($member)
            ->putJson("/api/v1/tools/{$tool->id}", $payload)
            ->assertOk()
            ->assertJsonPath('data.name', 'Copilot')
            ->assertJsonPath('data.categories.*.id', $payload['category_ids']);
        $this->assertDatabaseHas('tools', ['id' => $tool->id, 'name' => 'Copilot']);
        $this->assertDatabaseCount('category_tool', 1);
    }

    public function test_patch_changes_only_the_given_fields(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->for($member, 'creator')->hasAttached(Category::factory())->create();

        $this->actingAs($member)
            ->patchJson("/api/v1/tools/{$tool->id}", ['name' => 'Renamed'])
            ->assertOk();

        $this->assertDatabaseHas('tools', [
            'id' => $tool->id,
            'name' => 'Renamed',
            'description' => $tool->description,
        ]);
        $this->assertDatabaseCount('category_tool', 1);
    }

    public function test_returns_403_when_member_changes_a_tool_of_someone_else(): void
    {
        $tool = Tool::factory()->create();
        $member = $this->member();

        $this->actingAs($member)->patchJson("/api/v1/tools/{$tool->id}", ['name' => 'Hijacked'])->assertForbidden();
        $this->actingAs($member)->deleteJson("/api/v1/tools/{$tool->id}")->assertForbidden();

        $this->assertDatabaseHas('tools', ['id' => $tool->id, 'name' => $tool->name]);
    }

    public function test_creator_deletes_their_tool(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->for($member, 'creator')->create();

        $this->actingAs($member)->deleteJson("/api/v1/tools/{$tool->id}")->assertNoContent();

        $this->assertModelMissing($tool);
    }

    public function test_tool_is_kept_when_its_creator_is_deleted(): void
    {
        $tool = Tool::factory()->create();
        $tool->creator->delete();

        $this->actingAs($this->member())
            ->getJson("/api/v1/tools/{$tool->id}")
            ->assertOk()
            ->assertJsonPath('data.creator', null);
    }

    public function test_tool_of_a_member_waits_for_approval_and_only_they_and_owners_see_it(): void
    {
        $member = $this->member();
        $id = $this->actingAs($member)
            ->postJson('/api/v1/tools', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->json('data.id');

        $this->getJson('/api/v1/tools')->assertJsonPath('data.*.id', [$id]);
        $this->actingAs(User::factory()->owner()->create())->getJson("/api/v1/tools/{$id}")->assertOk();
        $this->actingAs($this->member());
        $this->getJson('/api/v1/tools')->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/tools/{$id}")->assertForbidden();
        $this->getJson("/api/v1/tools/{$id}/recommendations")->assertForbidden();
        $this->putJson("/api/v1/tools/{$id}/recommendation", ['roles' => ['qa']])->assertForbidden();
    }

    public function test_tool_of_an_owner_is_approved_at_once(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/tools', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'approved');
    }

    public function test_status_cannot_be_set_when_sharing_or_editing(): void
    {
        $id = $this->actingAs($this->member())
            ->postJson('/api/v1/tools', $this->payload(['status' => 'approved']))
            ->assertJsonPath('data.status', 'pending')
            ->json('data.id');

        $this->patchJson("/api/v1/tools/{$id}", ['status' => 'approved'])->assertJsonPath('data.status', 'pending');
    }

    public function test_rejected_tool_is_reviewed_again_after_its_creator_changes_it(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->rejected()->for($member, 'creator')->create();

        $this->actingAs($member)
            ->patchJson("/api/v1/tools/{$tool->id}", ['name' => 'Improved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');
    }

    private function member(): User
    {
        return User::factory()->withRole(UserRole::Backend)->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Copilot',
            'type' => 'tool',
            'url' => 'https://example.com/copilot',
            'description' => 'Suggests code while you type.',
            'category_ids' => [Category::factory()->create()->id],
            ...$overrides,
        ];
    }
}
