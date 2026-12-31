<?php

namespace App\Enums;

enum UserRole: string
{
    case Backend = 'backend';
    case Frontend = 'frontend';
    case Qa = 'qa';
    case Designer = 'designer';
    case ProjectManager = 'project_manager';
    case ProductManager = 'product_manager';
    case DataScientist = 'data_scientist';
    case Owner = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::Backend => 'Backend',
            self::Frontend => 'Frontend',
            self::Qa => 'QA',
            self::Designer => 'Designer',
            self::ProjectManager => 'Project manager',
            self::ProductManager => 'Product manager',
            self::DataScientist => 'Data scientist',
            self::Owner => 'Owner',
        };
    }
}
