<?php

namespace Tests\Unit\Models;

use App\Enums\UserRole;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    /**
     * @return array<string, array{UserRole|null, bool, bool}>
     */
    public static function roles(): array
    {
        return [
            'no role' => [null, false, false],
            'backend' => [UserRole::Backend, true, false],
            'frontend' => [UserRole::Frontend, true, false],
            'qa' => [UserRole::Qa, true, false],
            'designer' => [UserRole::Designer, true, false],
            'project manager' => [UserRole::ProjectManager, true, false],
            'product manager' => [UserRole::ProductManager, true, false],
            'data scientist' => [UserRole::DataScientist, true, false],
            'owner' => [UserRole::Owner, true, true],
        ];
    }

    #[DataProvider('roles')]
    public function test_any_role_makes_a_member_but_only_the_owner_role_makes_an_owner(?UserRole $role, bool $isMember, bool $isOwner): void
    {
        $user = (new User)->forceFill(['role' => $role]);

        $this->assertSame($isMember, $user->isMember());
        $this->assertSame($isOwner, $user->isOwner());
    }
}
