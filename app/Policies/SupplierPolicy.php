<?php

namespace App\Policies;

use App\Enums\UserRole;

class SupplierPolicy extends RolePolicy
{
    protected function viewRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::Gudang];
    }

    protected function writeRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::Gudang];
    }
}
