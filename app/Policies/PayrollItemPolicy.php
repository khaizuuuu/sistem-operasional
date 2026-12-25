<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PayrollItemPolicy extends RolePolicy
{
    protected function viewRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::HrPayroll, UserRole::Keuangan];
    }

    protected function writeRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::HrPayroll];
    }

    public function view(User $user, Model $model): bool
    {
        return parent::view($user, $model) || $model->payroll?->employee?->user_id === $user->id;
    }
}
