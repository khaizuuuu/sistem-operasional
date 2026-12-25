<?php

namespace App\Policies;

use App\Enums\UserRole;

class ProductPolicy extends RolePolicy
{
    protected function viewRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::Gudang, UserRole::Keuangan];
    }

    protected function writeRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::Gudang];
    }
}
