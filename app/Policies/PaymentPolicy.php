<?php

namespace App\Policies;

use App\Enums\UserRole;

class PaymentPolicy extends RolePolicy
{
    protected function viewRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::Keuangan];
    }

    protected function writeRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::Keuangan];
    }
}
