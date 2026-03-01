<?php

namespace App\Policies;

use App\Models\Repair;
use App\Models\User;

class RepairPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Repair $repair): bool
    {
        if ($this->getBusinessId($user) !== (int) $repair->business_id) {
            return false;
        }

        if ($user->canManageTeamRepairs() || $user->isOperationalTechnician()) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Repair $repair): bool
    {
        if ($this->getBusinessId($user) !== (int) $repair->business_id) {
            return false;
        }

        if ($user->canManageTeamRepairs()) {
            return true;
        }

        return $this->isAssignedOrAssistant($user, $repair);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Repair $repair): bool
    {
        return $this->getBusinessId($user) === (int) $repair->business_id
            && $user->canManageTeamRepairs();
    }

    private function getBusinessId(User $user): int
    {
        return $user->parent_id ?: $user->id;
    }

    private function isAssignedOrAssistant(User $user, Repair $repair): bool
    {
        if ((int) ($repair->technician_id ?? 0) === (int) $user->id) {
            return true;
        }

        return $repair->assistingTechnicians()
            ->where('users.id', $user->id)
            ->exists();
    }
}
