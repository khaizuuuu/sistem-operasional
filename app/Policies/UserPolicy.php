<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin, UserRole::HrPayroll);
    }

    public function view(User $authUser, User $model): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin, UserRole::HrPayroll)
            || $authUser->id === $model->id;
    }

    public function create(User $authUser): bool
    {
        return $authUser->isSuperAdmin();
    }

    public function update(User $authUser, User $model): bool
    {
        return $authUser->isSuperAdmin();
    }

    public function delete(User $authUser, User $model): bool
    {
        return $authUser->isSuperAdmin() && $authUser->id !== $model->id;
    }
}
