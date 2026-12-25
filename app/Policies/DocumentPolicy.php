<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\Payroll;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DocumentPolicy extends RolePolicy
{
    protected function viewRoles(): array
    {
        return UserRole::cases();
    }

    protected function writeRoles(): array
    {
        return [
            UserRole::SuperAdmin,
            UserRole::HrPayroll,
            UserRole::Gudang,
            UserRole::Keuangan,
        ];
    }

    public function view(User $user, Model $model): bool
    {
        if (! $model instanceof Document) {
            return false;
        }

        return Document::query()
            ->whereKey($model->id)
            ->visibleTo($user)
            ->exists();
    }

    public function update(User $user, Model $model): bool
    {
        return parent::update($user, $model) && $this->view($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (in_array($model->getAttribute('documentable_type'), [Payroll::class, Invoice::class], true)) {
            return false;
        }

        return parent::delete($user, $model) && $model->getAttribute('uploaded_by') === $user->id;
    }
}
