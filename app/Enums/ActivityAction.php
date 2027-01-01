<?php

namespace App\Enums;

enum ActivityAction: string
{
    case ToolCreated = 'tool_created';
    case ToolUpdated = 'tool_updated';
    case ToolDeleted = 'tool_deleted';
    case ToolApproved = 'tool_approved';
    case ToolRejected = 'tool_rejected';
    case CategoryCreated = 'category_created';
    case CategoryRenamed = 'category_renamed';
    case CategoryDeleted = 'category_deleted';
    case RoleChanged = 'role_changed';
    case EmailChanged = 'email_changed';
    case AccountDeleted = 'account_deleted';
}
