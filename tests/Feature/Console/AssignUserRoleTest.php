<?php

namespace Tests\Feature\Console;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignUserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigns_the_role(): void
    {
        $user = User::factory()->create();

        $this->artisan('users:assign-role', ['email' => $user->email, 'role' => 'owner'])->assertSuccessful();

        $this->assertSame(UserRole::Owner, $user->fresh()->role);
    }

    public function test_fails_for_an_unknown_role(): void
    {
        $user = User::factory()->create();

        $this->artisan('users:assign-role', ['email' => $user->email, 'role' => 'boss'])->assertFailed();

        $this->assertNull($user->fresh()->role);
    }

    public function test_fails_for_an_unknown_email(): void
    {
        $this->artisan('users:assign-role', ['email' => 'nobody@example.com', 'role' => 'owner'])->assertFailed();
    }
}
