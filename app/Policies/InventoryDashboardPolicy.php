<?php

namespace App\Policies;

use App\Models\User;

class InventoryDashboardPolicy
{
    public function view(User $user): bool
    {
        return $user->hasAccess('admin')
            || ($user->hasAccess('inventory_dashboard.view') && $user->inventoryDashboardWarehouses()->exists());
    }

    public function manageWarehouses(User $actor, User $target): bool
    {
        return $actor->hasAccess('admin')
            && $actor->can('canEditAuthFields', $target)
            && $actor->can('editableOnDemo');
    }
}
