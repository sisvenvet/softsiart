<?php

namespace Tests\Feature\Policies;

use App\Enums\UserRole;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ToolPolicyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{UserRole, bool}>
     */
    public static function roles(): array
    {
        return [
            'backend' => [UserRole::Backend, false],
            'frontend' => [UserRole::Frontend, false],
            'qa' => [UserRole::Qa, false],
            'designer' => [UserRole::Designer, false],
            'project manager' => [UserRole::ProjectManager, false],
            'product manager' => [UserRole::ProductManager, false],
            'data scientist' => [UserRole::DataScientist, false],
            'owner' => [UserRole::Owner, true],
        ];
    }

    #[DataProvider('roles')]
    public function test_members_view_and_create_tools_but_only_owners_manage_those_of_others(UserRole $role, bool $managesOthers): void
    {
        $user = User::factory()->withRole($role)->create();
        $tool = Tool::factory()->create();

        $this->assertTrue($user->can('viewAny', Tool::class));
        $this->assertTrue($user->can('view', $tool));
        $this->assertTrue($user->can('create', Tool::class));
        $this->assertSame($managesOthers, $user->can('update', $tool));
        $this->assertSame($managesOthers, $user->can('delete', $tool));
    }

    public function test_member_manages_their_own_tool(): void
    {
        $user = User::factory()->withRole(UserRole::Qa)->create();
        $tool = Tool::factory()->for($user, 'creator')->create();

        $this->assertTrue($user->can('update', $tool));
        $this->assertTrue($user->can('delete', $tool));
    }

    public function test_user_without_a_role_has_no_access_even_to_their_own_tool(): void
    {
        $user = User::factory()->create();
        $tool = Tool::factory()->for($user, 'creator')->create();

        $this->assertFalse($user->can('viewAny', Tool::class));
        $this->assertFalse($user->can('view', $tool));
        $this->assertFalse($user->can('create', Tool::class));
        $this->assertFalse($user->can('update', $tool));
        $this->assertFalse($user->can('delete', $tool));
    }
}
