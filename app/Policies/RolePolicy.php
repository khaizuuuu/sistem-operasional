<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class RolePolicy
{
    /**
     * @return list<UserRole>
     */
    abstract protected function viewRoles(): array;

    /**
     * @return list<UserRole>
     */
    abstract protected function writeRoles(): array;

    public function viewAny(User $user): bool
    {
        return $user->hasRole(...$this->viewRoles());
    }

    public function view(User $user, Model $model): bool
    {
        return $user->hasRole(...$this->viewRoles());
    }

    public function create(User $user): bool
    {
        return $user->hasRole(...$this->writeRoles());
    }

    public function update(User $user, Model $model): bool
    {
        return $user->hasRole(...$this->writeRoles());
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->hasRole(...$this->writeRoles());
    }

    protected function ownsEmployeeRecord(User $user, Model $model): bool
    {
        if ($model->relationLoaded('employee')) {
            return $model->getRelation('employee')?->user_id === $user->id;
        }

        return $model->employee()->where('user_id', $user->id)->exists();
    }
}
