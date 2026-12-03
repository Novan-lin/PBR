<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;

class BranchPolicy
{
    /**
     * Determine whether the user can view branches list.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    /**
     * Determine whether the user can manage branches.
     */
    public function manage(User $user): bool
    {
        return $user->isOwner();
    }

    /**
     * Determine whether the user can update a branch.
     */
    public function update(User $user, Branch $branch): bool
    {
        return $user->isOwner() && (int) $branch->organization_id === (int) $user->organization_id;
    }
}
