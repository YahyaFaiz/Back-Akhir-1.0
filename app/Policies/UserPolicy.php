<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine if the user can view the admin list.
     * All authenticated admin users can view (data is scoped by query).
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, User::ROLES);
    }

    /**
     * Determine if the user can view the given admin.
     */
    public function view(User $user, User $model): bool
    {
        return $user->canSeeUser($model);
    }

    /**
     * Determine if the user can create a new admin.
     * Only Super Admin and Admin Fakultas can create admins.
     */
    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdminFakultas();
    }

    /**
     * Determine if the user can update the given admin.
     */
    public function update(User $user, User $model): bool
    {
        // Cannot edit yourself (prevents self role-change)
        if ($user->id === $model->id) {
            return false;
        }

        // Super Admin can edit anyone else
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Must be within the user's scope AND have a higher role
        return $user->hasHigherRoleThan($model) && $user->canSeeUser($model);
    }

    /**
     * Determine if the user can delete the given admin.
     */
    public function delete(User $user, User $model): bool
    {
        // Cannot delete yourself
        if ($user->id === $model->id) {
            return false;
        }

        // Super Admin can delete anyone else
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Must be within the user's scope AND have a higher role
        return $user->hasHigherRoleThan($model) && $user->canSeeUser($model);
    }

    /**
     * Determine if the user can toggle the active status of the given admin.
     * Uses the same rules as update.
     */
    public function toggleStatus(User $user, User $model): bool
    {
        return $this->update($user, $model);
    }
}
