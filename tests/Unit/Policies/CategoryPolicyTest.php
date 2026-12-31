<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use App\Policies\CategoryPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CategoryPolicyTest extends TestCase
{
    /**
     * @return array<string, array{UserRole|null, bool, bool}>
     */
    public static function roles(): array
    {
        return [
            'no role' => [null, false, false],
            'member' => [UserRole::Designer, true, false],
            'owner' => [UserRole::Owner, true, true],
        ];
    }

    #[DataProvider('roles')]
    public function test_members_see_categories_but_only_owners_manage_them(?UserRole $role, bool $sees, bool $manages): void
    {
        $user = (new User)->forceFill(['role' => $role]);
        $policy = new CategoryPolicy;

        $this->assertSame($sees, $policy->viewAny($user));
        $this->assertSame($manages, $policy->create($user));
        $this->assertSame($manages, $policy->update($user, new Category));
        $this->assertSame($manages, $policy->delete($user, new Category));
    }
}
