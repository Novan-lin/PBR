<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    /**
     * Determine whether the user can view the conversation.
     */
    public function view(User $user, Conversation $conversation): bool
    {
        if ((int) $conversation->organization_id !== (int) $user->organization_id) {
            return false;
        }

        if ($user->isOwner()) {
            return true;
        }

        if ($user->isBranchManager()) {
            return (int) $conversation->branch_id === (int) $user->branch_id;
        }

        if ($user->isAgent()) {
            if ((int) $conversation->branch_id !== (int) $user->branch_id) {
                return false;
            }

            return $conversation->assigned_to === null || (int) $conversation->assigned_to === (int) $user->id;
        }

        return false;
    }

    /**
     * Determine whether the user can reply or add internal notes.
     */
    public function reply(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }

    /**
     * Determine whether the user can update the status.
     */
    public function updateStatus(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }

    /**
     * Determine whether the user can update the priority.
     */
    public function updatePriority(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }

    /**
     * Determine whether the user can assign/reassign the conversation.
     */
    public function assign(User $user, Conversation $conversation): bool
    {
        if ((int) $conversation->organization_id !== (int) $user->organization_id) {
            return false;
        }

        if ($user->isOwner()) {
            return true;
        }

        if ($user->isBranchManager()) {
            return (int) $conversation->branch_id === (int) $user->branch_id;
        }

        return false;
    }

    /**
     * Determine whether an agent can claim an unassigned conversation.
     */
    public function claim(User $user, Conversation $conversation): bool
    {
        if ((int) $conversation->organization_id !== (int) $user->organization_id) {
            return false;
        }

        if ($conversation->assigned_to !== null) {
            return false;
        }

        if ($user->isOwner()) {
            return true;
        }

        return (int) $conversation->branch_id === (int) $user->branch_id;
    }
}
