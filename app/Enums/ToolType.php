<?php

namespace App\Enums;

enum ToolType: string
{
    case Tool = 'tool';
    case Library = 'library';
    case Application = 'application';
}
