<?php

namespace Tests\Unit\Enums;

use App\Enums\UserRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function labels(): array
    {
        return [
            'one word' => ['backend', 'Backend'],
            'abbreviation' => ['qa', 'QA'],
            'several words' => ['project_manager', 'Project manager'],
        ];
    }

    #[DataProvider('labels')]
    public function test_stored_role_has_a_readable_label(string $stored, string $label): void
    {
        $this->assertSame($label, UserRole::from($stored)->label());
    }

    public function test_every_role_has_its_own_label(): void
    {
        $labels = array_map(fn (UserRole $role): string => $role->label(), UserRole::cases());

        $this->assertSame($labels, array_unique($labels));
    }
}
