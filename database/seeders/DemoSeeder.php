<?php

namespace Database\Seeders;

use App\Enums\ToolStatus;
use App\Enums\ToolType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Rating;
use App\Models\Recommendation;
use App\Models\Role;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Create one demo user per role and a few example tools.
     *
     * These accounts share a publicly known password, so they must never reach production.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Demo data is not created in production.');

            return;
        }

        foreach (UserRole::cases() as $role) {
            $email = str_replace('_', '-', $role->value).'@example.com';

            if (User::where('email', $email)->doesntExist()) {
                User::factory()->withRole($role)->create([
                    'name' => "Demo {$role->label()}",
                    'email' => $email,
                ]);
            }
        }

        $this->createTool('backend@example.com', ['coding', 'automation'], ['backend', 'frontend'], [
            'name' => 'Claude Code',
            'type' => ToolType::Application,
            'url' => 'https://claude.com/claude-code',
            'description' => 'AI coding assistant that works in the terminal and can read, edit and test a project.',
            'how_to_use' => 'Open a terminal in the project folder, run "claude" and describe the task.',
        ]);

        $this->createTool('backend@example.com', ['coding'], ['backend'], [
            'name' => 'Laravel Boost',
            'type' => ToolType::Library,
            'url' => 'https://github.com/laravel/boost',
            'description' => 'Gives AI assistants Laravel guidelines, documentation search and project tools.',
            'how_to_use' => 'Run "composer require laravel/boost --dev", then "php artisan boost:install".',
        ]);

        $this->createTool('qa@example.com', ['testing', 'automation'], ['qa', 'frontend'], [
            'name' => 'Playwright MCP',
            'type' => ToolType::Tool,
            'url' => 'https://github.com/microsoft/playwright-mcp',
            'description' => 'Lets an AI assistant control a browser, which helps with exploring and testing web pages.',
        ]);

        $this->createTool('designer@example.com', ['design'], ['designer'], [
            'name' => 'Penpot',
            'type' => ToolType::Application,
            'url' => 'https://penpot.app',
            'description' => 'Open source design and prototyping in the browser.',
        ], ToolStatus::Pending);

        $this->recommend('backend@example.com', 'https://claude.com/claude-code', [UserRole::Backend, UserRole::Frontend], 'Great for understanding unfamiliar code.');
        $this->recommend('frontend@example.com', 'https://claude.com/claude-code', [UserRole::Frontend], 'Speeds up building components.');
        $this->recommend('backend@example.com', 'https://github.com/laravel/boost', [UserRole::Backend], 'Keeps suggestions in line with our Laravel version.');
        $this->recommend('qa@example.com', 'https://github.com/microsoft/playwright-mcp', [UserRole::Qa, UserRole::Frontend], 'Good for reproducing bugs quickly.');

        $this->rate('backend@example.com', 'https://claude.com/claude-code', 5);
        $this->rate('frontend@example.com', 'https://claude.com/claude-code', 4);
        $this->rate('backend@example.com', 'https://github.com/laravel/boost', 4);

        $this->comment('frontend@example.com', 'https://claude.com/claude-code', 'Ask for a plan first. The result is much better.');
    }

    /**
     * @param  list<UserRole>  $roles
     */
    private function recommend(string $email, string $url, array $roles, string $note): void
    {
        Recommendation::firstOrCreate([
            'user_id' => User::where('email', $email)->firstOrFail()->id,
            'tool_id' => Tool::where('url', $url)->firstOrFail()->id,
        ], ['roles' => $roles, 'note' => $note]);
    }

    private function rate(string $email, string $url, int $score): void
    {
        Rating::firstOrCreate([
            'user_id' => User::where('email', $email)->firstOrFail()->id,
            'tool_id' => Tool::where('url', $url)->firstOrFail()->id,
        ], ['score' => $score]);
    }

    private function comment(string $email, string $url, string $body): void
    {
        Comment::firstOrCreate([
            'user_id' => User::where('email', $email)->firstOrFail()->id,
            'tool_id' => Tool::where('url', $url)->firstOrFail()->id,
            'body' => $body,
        ]);
    }

    /**
     * @param  list<string>  $categorySlugs
     * @param  list<string>  $roleSlugs
     * @param  array<string, mixed>  $attributes
     */
    private function createTool(string $email, array $categorySlugs, array $roleSlugs, array $attributes, ToolStatus $status = ToolStatus::Approved): void
    {
        if (Tool::where('url', $attributes['url'])->exists()) {
            return;
        }

        $tool = User::where('email', $email)->firstOrFail()->tools()->make($attributes);
        $tool->status = $status;
        $tool->save();
        $tool->categories()->sync(Category::whereIn('slug', $categorySlugs)->pluck('id'));
        $tool->roles()->sync(Role::whereIn('slug', $roleSlugs)->pluck('id'));
    }
}
