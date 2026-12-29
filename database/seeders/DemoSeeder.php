<?php

namespace Database\Seeders;

use App\Enums\ToolType;
use App\Enums\UserRole;
use App\Models\Category;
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

        $this->createTool('backend@example.com', ['coding', 'automation'], [
            'name' => 'Claude Code',
            'type' => ToolType::Application,
            'url' => 'https://claude.com/claude-code',
            'description' => 'AI coding assistant that works in the terminal and can read, edit and test a project.',
            'how_to_use' => 'Open a terminal in the project folder, run "claude" and describe the task.',
        ]);

        $this->createTool('backend@example.com', ['coding'], [
            'name' => 'Laravel Boost',
            'type' => ToolType::Library,
            'url' => 'https://github.com/laravel/boost',
            'description' => 'Gives AI assistants Laravel guidelines, documentation search and project tools.',
            'how_to_use' => 'Run "composer require laravel/boost --dev", then "php artisan boost:install".',
        ]);

        $this->createTool('qa@example.com', ['testing', 'automation'], [
            'name' => 'Playwright MCP',
            'type' => ToolType::Tool,
            'url' => 'https://github.com/microsoft/playwright-mcp',
            'description' => 'Lets an AI assistant control a browser, which helps with exploring and testing web pages.',
        ]);
    }

    /**
     * @param  list<string>  $categorySlugs
     * @param  array<string, mixed>  $attributes
     */
    private function createTool(string $email, array $categorySlugs, array $attributes): void
    {
        if (Tool::where('url', $attributes['url'])->exists()) {
            return;
        }

        $tool = User::where('email', $email)->firstOrFail()->tools()->create($attributes);
        $tool->categories()->sync(Category::whereIn('slug', $categorySlugs)->pluck('id'));
    }
}
