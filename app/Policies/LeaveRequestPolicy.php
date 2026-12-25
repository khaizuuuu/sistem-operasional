<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class LeaveRequestPolicy extends RolePolicy
{
    protected function viewRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::HrPayroll];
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

    public function create(User $user): bool
    {
        return parent::create($user) || $user->employee()->exists();
    }

    public function delete(User $user, Model $model): bool
    {
        return parent::delete($user, $model)
            || ($model->getAttribute('status') === 'pending' && $this->ownsEmployeeRecord($user, $model));
    }
}
