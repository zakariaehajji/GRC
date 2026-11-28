<?php

namespace App\Policies;

use App\Models\Engagement;
use App\Models\User;

class EngagementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('engagements.view');
    }

    public function view(User $user, Engagement $engagement): bool
    {
        return $user->hasPermission('engagements.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('engagements.manage');
    }

    public function update(User $user, Engagement $engagement): bool
    {
        return $user->hasPermission('engagements.manage');
    }

    public function delete(User $user, Engagement $engagement): bool
    {
        return $user->hasPermission('engagements.manage');
    }
}
