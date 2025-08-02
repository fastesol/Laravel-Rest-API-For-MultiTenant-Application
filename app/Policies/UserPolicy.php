<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user)
    {
        return $user->hasPermissionTo('view_user');
    }

    /**
     * Check if user can revoke access from another user
     */
    public function revokeAccess(User $user, User $model)
    {
        // Users cannot revoke their own access
        if ($user->id === $model->id) {
            return false;
        }

        // Cannot revoke access from users with owner role
        if ($model->hasOwnerRole()) {
            return false;
        }

        return $user->hasPermissionTo('delete_user');
    }

    /**
     * Check if user can update roles of another user
     */
    public function updateRole(User $user, User $model)
    {
        // Users cannot update their own roles
        if ($user->id === $model->id) {
            return false;
        }

        return $user->hasPermissionTo('update_user');
    }

    /**
     * Check if user can delegate access to another user
     */
    public function delegateAccess(User $user)
    {
        return $user->hasPermissionTo('create_user');
    }

    /**
     * Check if user can check if another user exists
     */
    public function checkExists(User $user)
    {
        return $user->hasPermissionTo('create_user');
    }
} 