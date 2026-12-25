<?php

namespace App\Policies;

use App\Enums\UserRole;

class SalaryComponentPolicy extends RolePolicy
{
    protected function viewRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::HrPayroll];
    }

    protected function writeRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::HrPayroll];
    }
}
