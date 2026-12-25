<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogPolicy
{
    public function viewAny(User $authUser): bool
    {
        return $authUser->isSuperAdmin();
    }

    public function view(User $authUser, ActivityLog $activityLog): bool
    {
        return $authUser->isSuperAdmin();
    }
}
