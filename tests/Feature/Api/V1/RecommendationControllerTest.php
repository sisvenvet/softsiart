<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\Recommendation;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RecommendationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_when_not_signed_in(): void
    {
        $tool = Tool::factory()->create();

        $this->putJson("/api/v1/tools/{$tool->id}/recommendation", ['roles' => ['qa']])->assertUnauthorized();
    }

    public function test_returns_403_when_user_has_no_role(): void
    {
        $user = User::factory()->create();
        $recommendation = Recommendation::factory()->for($user)->create();
        $url = "/api/v1/tools/{$recommendation->tool_id}/recommendation";

        $this->actingAs($user)->getJson("{$url}s")->assertForbidden();
        $this->actingAs($user)->putJson($url, ['roles' => ['qa']])->assertForbidden();
        $this->actingAs($user)->deleteJson($url)->assertForbidden();

        $this->assertModelExists($recommendation);
        $this->assertSame([UserRole::Backend], $recommendation->fresh()->roles->all());
    }

    public function test_member_recommends_a_tool_of_someone_else_for_several_roles(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->create();

        $this->actingAs($member)
            ->putJson("/api/v1/tools/{$tool->id}/recommendation", [
                'roles' => ['qa', 'designer'],
                'note' => 'Saves time.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.roles', ['qa', 'designer'])
            ->assertJsonPath('data.note', 'Saves time.')
            ->assertJsonPath('data.user.id', $member->id);

        $recommendation = $tool->recommendations()->sole();
        $this->assertSame($member->id, $recommendation->user_id);
        $this->assertSame([UserRole::Qa, UserRole::Designer], $recommendation->roles->all());
    }

    public function test_recommending_again_replaces_only_the_users_own_recommendation(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->create();
        $own = Recommendation::factory()->for($member)->for($tool)->create();
        $other = Recommendation::factory()->for($tool)->create();

        $this->actingAs($member)
            ->putJson("/api/v1/tools/{$tool->id}/recommendation", ['roles' => ['qa']])
            ->assertOk();

        $this->assertDatabaseCount('recommendations', 2);
        $this->assertSame([UserRole::Qa], $own->fresh()->roles->all());
        $this->assertNull($own->fresh()->note);
        $this->assertSame([UserRole::Backend], $other->fresh()->roles->all());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'no roles' => [['roles' => []], 'roles'],
            'unknown role' => [['roles' => ['boss']], 'roles.0'],
            'note too long' => [['roles' => ['qa'], 'note' => str_repeat('a', 1001)], 'note'],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('invalidPayloads')]
    public function test_returns_422_for_invalid_payload(array $payload, string $errorKey): void
    {
        $tool = Tool::factory()->create();

        $this->actingAs($this->member())
            ->putJson("/api/v1/tools/{$tool->id}/recommendation", $payload)
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($errorKey);
        $this->assertDatabaseCount('recommendations', 0);
    }

    public function test_withdrawing_removes_only_the_users_own_recommendation(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->create();
        $own = Recommendation::factory()->for($member)->for($tool)->create();
        $other = Recommendation::factory()->for($tool)->create();

        $this->actingAs($member)
            ->deleteJson("/api/v1/tools/{$tool->id}/recommendation")
            ->assertNoContent();

        $this->assertModelMissing($own);
        $this->assertModelExists($other);
    }

    public function test_lists_recommendations_of_the_tool_without_exposing_emails(): void
    {
        $recommendation = Recommendation::factory()->create();
        Recommendation::factory()->create();

        $this->actingAs($this->member())
            ->getJson("/api/v1/tools/{$recommendation->tool_id}/recommendations")
            ->assertOk()
            ->assertJsonPath('data.*.id', [$recommendation->id])
            ->assertJsonPath('data.0.user.name', $recommendation->user->name)
            ->assertJsonMissingPath('data.0.user.email');
    }

    public function test_tool_list_is_filtered_by_recommended_role(): void
    {
        $forQa = Tool::factory()->create();
        Recommendation::factory()->for($forQa)->forRoles(UserRole::Backend, UserRole::Qa)->create();
        Recommendation::factory()->forRoles(UserRole::Designer)->create();
        Tool::factory()->create();

        $this->actingAs($this->member())
            ->getJson('/api/v1/tools?recommended_for=qa')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$forQa->id]);
    }

    public function test_returns_422_when_filtering_by_an_unknown_role(): void
    {
        $this->actingAs($this->member())
            ->getJson('/api/v1/tools?recommended_for=boss')
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('recommended_for');
    }

    public function test_recommended_sort_ranks_by_total_or_by_the_filtered_role(): void
    {
        $popularOverall = Tool::factory()->create();
        Recommendation::factory()->count(2)->for($popularOverall)->forRoles(UserRole::Designer)->create();
        Recommendation::factory()->for($popularOverall)->forRoles(UserRole::Qa)->create();
        $popularWithQa = Tool::factory()->create();
        Recommendation::factory()->count(2)->for($popularWithQa)->forRoles(UserRole::Qa)->create();
        $member = $this->member();

        $this->actingAs($member)
            ->getJson('/api/v1/tools?sort=recommended')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$popularOverall->id, $popularWithQa->id]);
        $this->actingAs($member)
            ->getJson('/api/v1/tools?sort=recommended&recommended_for=qa')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$popularWithQa->id, $popularOverall->id]);
    }

    public function test_tool_shows_counts_and_only_the_users_own_recommendation(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->create();
        Recommendation::factory()->for($tool)->forRoles(UserRole::Backend)->create();
        Recommendation::factory()->for($tool)->forRoles(UserRole::Designer)->create();

        $this->actingAs($member)
            ->getJson("/api/v1/tools/{$tool->id}")
            ->assertOk()
            ->assertJsonPath('data.recommendations_count', 2)
            ->assertJsonPath('data.recommended_for_my_role_count', 1)
            ->assertJsonPath('data.my_recommendation', null);

        $own = Recommendation::factory()->for($member)->for($tool)->create();

        $this->actingAs($member)
            ->getJson("/api/v1/tools/{$tool->id}")
            ->assertOk()
            ->assertJsonPath('data.my_recommendation.id', $own->id);
    }

    private function member(): User
    {
        return User::factory()->withRole(UserRole::Backend)->create();
    }
}
