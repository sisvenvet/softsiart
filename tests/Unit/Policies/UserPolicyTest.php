<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Policies\UserPolicy;
use PHPUnit\Framework\TestCase;

class UserPolicyTest extends TestCase
{
    public function test_owner_sees_people_and_changes_emails_and_the_role_of_someone_else(): void
    {
        $owner = $this->user(1, UserRole::Owner);

        $this->assertTrue((new UserPolicy)->viewAny($owner));
        $this->assertTrue((new UserPolicy)->updateRole($owner, $this->user(2, UserRole::Owner)));
        $this->assertTrue((new UserPolicy)->updateEmail($owner, $this->user(2, UserRole::Qa)));
        $this->assertTrue((new UserPolicy)->updateEmail($owner, $owner));
    }

    public function test_owner_does_not_change_their_own_role(): void
    {
        $owner = $this->user(1, UserRole::Owner);

        $this->assertFalse((new UserPolicy)->updateRole($owner, $this->user(1, UserRole::Owner)));
    }

    public function test_member_who_is_not_an_owner_neither_sees_people_nor_changes_roles_or_emails(): void
    {
        $member = $this->user(1, UserRole::Backend);

        $this->assertFalse((new UserPolicy)->viewAny($member));
        $this->assertFalse((new UserPolicy)->updateRole($member, $this->user(2, UserRole::Qa)));
        $this->assertFalse((new UserPolicy)->updateEmail($member, $member));
    }

    private function user(int $id, UserRole $role): User
    {
        return (new User)->forceFill(['id' => $id, 'role' => $role]);
    }
}
