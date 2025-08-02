<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user)
    {
        return $user->hasPermissionTo('view_role');
    }

    public function view(User $user, Role $role)
    {
        return $user->hasPermissionTo('view_role');
    }

    public function create(User $user)
    {
        return $user->hasPermissionTo('create_role');
    }

    public function update(User $user, Role $role)
    {
        if ($role->is_owner) {
            return false;
        }
        return $user->hasPermissionTo('update_role');
    }

    public function delete(User $user, Role $role)
    {
        if ($role->is_owner) {
            return false;
        }
        return $user->hasPermissionTo('delete_role');
    }
} 