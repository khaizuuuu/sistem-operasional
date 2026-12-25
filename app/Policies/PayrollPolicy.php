<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PayrollPolicy extends RolePolicy
{
    protected function viewRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::HrPayroll, UserRole::Keuangan];
    }

    protected function writeRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::HrPayroll];
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Model $model): bool
    {
        return parent::view($user, $model) || $this->ownsEmployeeRecord($user, $model);
    }

    public function update(User $user, Model $model): bool
    {
        return parent::update($user, $model) && $model->getAttribute('status') === 'draft';
    }

    public function delete(User $user, Model $model): bool
    {
        return parent::delete($user, $model) && $model->getAttribute('status') === 'draft';
    }
}
