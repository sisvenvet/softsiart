<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\Rating;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RatingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_when_not_signed_in(): void
    {
        $tool = Tool::factory()->create();

        $this->putJson("/api/v1/tools/{$tool->id}/rating", ['score' => 5])->assertUnauthorized();
    }

    public function test_returns_403_when_user_has_no_role(): void
    {
        $user = User::factory()->create();
        $rating = Rating::factory()->for($user)->create(['score' => 2]);
        $url = "/api/v1/tools/{$rating->tool_id}/rating";

        $this->actingAs($user)->putJson($url, ['score' => 5])->assertForbidden();
        $this->actingAs($user)->deleteJson($url)->assertForbidden();

        $this->assertSame(2, $rating->fresh()->score);
    }

    public function test_returns_403_when_the_tool_is_not_approved(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->pending()->for($member, 'creator')->create();

        $this->actingAs($member)->putJson("/api/v1/tools/{$tool->id}/rating", ['score' => 5])->assertForbidden();

        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_rating_again_replaces_only_the_users_own_rating(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->create();
        $other = Rating::factory()->for($tool)->create(['score' => 1]);

        $this->actingAs($member)->putJson("/api/v1/tools/{$tool->id}/rating", ['score' => 3])->assertNoContent();
        $this->actingAs($member)->putJson("/api/v1/tools/{$tool->id}/rating", ['score' => 5])->assertNoContent();

        $this->assertDatabaseCount('ratings', 2);
        $this->assertSame(5, $tool->ratings()->whereBelongsTo($member)->sole()->score);
        $this->assertSame(1, $other->fresh()->score);
    }

    #[TestWith([null])]
    #[TestWith([0])]
    #[TestWith([6])]
    #[TestWith([4.5])]
    public function test_returns_422_for_an_invalid_score(int|float|null $score): void
    {
        $tool = Tool::factory()->create();

        $this->actingAs($this->member())
            ->putJson("/api/v1/tools/{$tool->id}/rating", ['score' => $score])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('score');

        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_removing_deletes_only_the_users_own_rating(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->create();
        $own = Rating::factory()->for($member)->for($tool)->create();
        $other = Rating::factory()->for($tool)->create();

        $this->actingAs($member)->deleteJson("/api/v1/tools/{$tool->id}/rating")->assertNoContent();

        $this->assertModelMissing($own);
        $this->assertModelExists($other);
    }

    public function test_tool_shows_the_average_and_the_users_own_rating(): void
    {
        $member = $this->member();
        $tool = Tool::factory()->create();

        $this->actingAs($member)
            ->getJson("/api/v1/tools/{$tool->id}")
            ->assertOk()
            ->assertJsonPath('data.ratings_count', 0)
            ->assertJsonPath('data.average_rating', null)
            ->assertJsonPath('data.my_rating', null);

        Rating::factory()->for($tool)->for($member)->create(['score' => 5]);
        Rating::factory()->for($tool)->count(2)->create(['score' => 4]);

        $this->actingAs($member)
            ->getJson("/api/v1/tools/{$tool->id}")
            ->assertOk()
            ->assertJsonPath('data.ratings_count', 3)
            ->assertJsonPath('data.average_rating', 4.3)
            ->assertJsonPath('data.my_rating', 5);
    }

    public function test_rating_sort_puts_the_highest_average_first_and_unrated_tools_last(): void
    {
        $unrated = Tool::factory()->create();
        $good = Tool::factory()->create();
        Rating::factory()->for($good)->create(['score' => 4]);
        $goodWithMoreRatings = Tool::factory()->create();
        Rating::factory()->count(2)->for($goodWithMoreRatings)->create(['score' => 4]);
        $best = Tool::factory()->create();
        Rating::factory()->for($best)->create(['score' => 5]);

        $this->actingAs($this->member())
            ->getJson('/api/v1/tools?sort=rating')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$best->id, $goodWithMoreRatings->id, $good->id, $unrated->id]);
    }

    private function member(): User
    {
        return User::factory()->withRole(UserRole::Backend)->create();
    }
}
