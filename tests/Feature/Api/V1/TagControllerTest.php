<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\Tag;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_lists_only_tags_in_use_by_name(): void
    {
        Tool::factory()->hasAttached(Tag::factory()->count(2)->sequence(['name' => 'testing'], ['name' => 'chat']))->create();
        Tag::factory()->create(['name' => 'unused']);
        Tool::factory()->pending()->hasAttached(Tag::factory()->create(['name' => 'awaiting approval']))->create();

        $this->actingAs(User::factory()->withRole(UserRole::Qa)->create())
            ->getJson('/api/v1/tags')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['chat', 'testing']);
    }

    public function test_returns_403_when_user_without_a_role_lists_tags(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/v1/tags')->assertForbidden();
    }
}
