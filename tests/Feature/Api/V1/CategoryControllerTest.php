<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_lists_categories_by_name_with_tool_counts(): void
    {
        Category::factory()->create(['name' => 'Testing']);
        Category::factory()->has(Tool::factory()->count(2))->create(['name' => 'Coding']);

        $this->actingAs(User::factory()->withRole(UserRole::Qa)->create())
            ->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Coding', 'Testing'])
            ->assertJsonPath('data.*.tools_count', [2, 0]);
    }

    public function test_list_is_cached_until_a_category_changes(): void
    {
        $category = Category::factory()->create(['name' => 'Coding']);
        $this->actingAs(User::factory()->owner()->create())->getJson('/api/v1/categories')->assertOk();

        DB::enableQueryLog();
        $this->getJson('/api/v1/categories')->assertJsonPath('data.*.name', ['Coding']);
        $this->assertSame([], DB::getQueryLog());

        $this->putJson("/api/v1/categories/{$category->id}", ['name' => 'Testing'])->assertOk();
        $this->getJson('/api/v1/categories')->assertJsonPath('data.*.name', ['Testing']);
    }

    public function test_returns_403_when_user_without_a_role_lists_categories(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/v1/categories')
            ->assertForbidden();
    }

    public function test_returns_403_when_non_owner_manages_categories(): void
    {
        $category = Category::factory()->create(['name' => 'Coding']);
        $member = User::factory()->withRole(UserRole::ProjectManager)->create();

        $this->actingAs($member)->postJson('/api/v1/categories', ['name' => 'New'])->assertForbidden();
        $this->actingAs($member)->putJson("/api/v1/categories/{$category->id}", ['name' => 'New'])->assertForbidden();
        $this->actingAs($member)->deleteJson("/api/v1/categories/{$category->id}")->assertForbidden();

        $this->assertSame(['Coding'], Category::pluck('name')->all());
    }

    public function test_owner_creates_a_category_with_a_slug_from_its_name(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/categories', ['name' => 'CI/CD & Café 2'])
            ->assertCreated();

        $this->assertDatabaseHas('categories', ['name' => 'CI/CD & Café 2', 'slug' => 'cicd-cafe-2']);
    }

    #[TestWith(['Дизайн'])]
    #[TestWith(['Сoding'])]
    public function test_returns_422_when_a_name_has_cyrillic_letters(string $name): void
    {
        $category = Category::factory()->create(['name' => 'Testing']);
        $error = ['name' => 'Use only Latin letters in the category name, such as Design.'];

        $this->actingAs(User::factory()->owner()->create());
        $this->postJson('/api/v1/categories', ['name' => $name])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($error);
        $this->putJson("/api/v1/categories/{$category->id}", ['name' => $name])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($error);

        $this->assertSame(['Testing'], Category::pluck('name')->all());
    }

    public function test_returns_422_when_the_name_matches_an_existing_category(): void
    {
        Category::factory()->create(['name' => 'Code Review']);

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/categories', ['name' => 'code-review'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['name' => 'A category with this name already exists.']);
    }

    public function test_returns_422_when_the_name_has_no_letters_or_numbers(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/categories', ['name' => '!!!'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['name' => 'The category name must contain letters or numbers.']);
    }

    public function test_owner_renames_a_category_and_may_change_only_its_letter_case(): void
    {
        $category = Category::factory()->create(['name' => 'coding']);

        $this->actingAs(User::factory()->owner()->create())
            ->putJson("/api/v1/categories/{$category->id}", ['name' => 'Coding'])
            ->assertOk();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Coding']);
    }

    public function test_deleting_a_category_keeps_its_tools(): void
    {
        $category = Category::factory()->create();
        $tool = Tool::factory()->hasAttached($category)->create();

        $this->actingAs(User::factory()->owner()->create())
            ->deleteJson("/api/v1/categories/{$category->id}")
            ->assertNoContent();

        $this->assertModelMissing($category);
        $this->assertModelExists($tool);
        $this->assertDatabaseCount('category_tool', 0);
    }
}
