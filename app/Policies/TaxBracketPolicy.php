<?php

namespace App\Policies;

use App\Enums\UserRole;

class TaxBracketPolicy extends RolePolicy
{
    protected function viewRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::HrPayroll, UserRole::Keuangan];
    }

    protected function writeRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::HrPayroll];
    }
}
