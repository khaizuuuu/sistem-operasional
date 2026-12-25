<?php

namespace App\Policies;

use App\Enums\UserRole;

class DocumentCategoryPolicy extends RolePolicy
{
    protected function viewRoles(): array
    {
        return UserRole::cases();
    }

    protected function writeRoles(): array
    {
        return [UserRole::SuperAdmin];
    }
}
