<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view team members list.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    /**
     * Determine whether the user can manage team members.
     */
    public function manage(User $user): bool
    {
        return $user->isOwner();
    }

    /**
     * Determine whether the user can edit/update another user.
     */
    public function update(User $user, User $target): bool
    {
        return $user->isOwner() && (int) $target->organization_id === (int) $user->organization_id;
    }
}
