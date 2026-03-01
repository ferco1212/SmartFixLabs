<?php

namespace App\Policies;

use App\Models\InventoryItem;
use App\Models\User;

class InventoryItemPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, InventoryItem $item): bool
    {
        return $this->getBusinessId($user) === (int) $item->business_id;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, InventoryItem $item): bool
    {
        return $this->getBusinessId($user) === (int) $item->business_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, InventoryItem $item): bool
    {
        return $this->getBusinessId($user) === (int) $item->business_id;
    }

    private function getBusinessId(User $user): int
    {
        return $user->parent_id ?: $user->id;
    }
}
