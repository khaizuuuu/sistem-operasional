<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class InvoicePolicy extends RolePolicy
{
    protected function viewRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::Keuangan];
    }

    protected function writeRoles(): array
    {
        return [UserRole::SuperAdmin, UserRole::Keuangan];
    }

    public function update(User $user, Model $model): bool
    {
        return parent::update($user, $model) && $model->getAttribute('status') === 'draft';
    }

    public function delete(User $user, Model $model): bool
    {
        return parent::delete($user, $model) && $model->getAttribute('status') === 'draft';
    }

    public function transition(User $user, Model $model): bool
    {
        return $user->hasRole(...$this->writeRoles());
    }
}
