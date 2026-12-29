<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('users:assign-role {email : The email address of the user} {role : The role to assign}')]
#[Description('Assign a role to a user, for example to set up the first owner')]
class AssignUserRole extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $role = UserRole::tryFrom($this->argument('role'));

        if ($role === null) {
            $this->error('Unknown role. Use one of: '.implode(', ', array_column(UserRole::cases(), 'value')));

            return self::FAILURE;
        }

        $user = User::firstWhere('email', $this->argument('email'));

        if ($user === null) {
            $this->error('No user has that email address.');

            return self::FAILURE;
        }

        $user->forceFill(['role' => $role])->save();

        $this->info("{$user->name} now has the role {$role->label()}.");

        return self::SUCCESS;
    }
}
