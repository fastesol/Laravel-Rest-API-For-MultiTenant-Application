<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

class TenantPolicy
{
    // Anyone can view Any tenants
    public function viewAny(User $user)
    {
        return true;
    }

    // Anyone can view specific tenant
    public function view(User $user)
    {
        return true;
    }

    // Anyone can create a tenant
    public function create(User $user)
    {
        return true;
    }

    // Only users who are part of the tenant and have 'update_tenant' permission can update
    public function update(User $user, Tenant $tenant)
    {
        // Check if user is attached to tenant
        if (! $user->tenants()->where('tenants.id', $tenant->id)->exists()) {
            return false;
        }
        

        // Check if user has 'update_tenant' permission for this tenant
        return $user->hasPermissionTo('update_tenant');
    }

    // Only users who are part of the tenant and have 'delete_tenant' permission can delete
    public function delete(User $user, Tenant $tenant)
    {
        // Check if user is attached to tenant
        if (! $user->tenants()->where('tenants.id', $tenant->id)->exists()) {
            return false;
        }
        // Check if user has 'delete_tenant' permission
        return $user->hasPermissionTo('delete_tenant');
    }
} 