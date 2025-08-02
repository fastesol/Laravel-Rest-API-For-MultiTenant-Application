<?php

namespace App\Traits;

use Spatie\Permission\Models\Role;

trait TenantAwareHasRoles
{
    public function roles()
    {
        $tenantId = app()->bound('currentTenant') ? app('currentTenant')->id : null;

        return $this->morphToMany(
            config('permission.models.role'),
            'model',
            config('permission.table_names.model_has_roles'),
            'model_id',
            config('permission.column_names.role_pivot_key')
        )
        ->where('roles.tenant_id', $tenantId)
        ->withPivot('tenant_id'); // Ensure tenant_id is always loaded in pivot
    }

    public function permissions()
    {
        return $this->morphToMany(
            config('permission.models.permission'),
            'model',
            config('permission.table_names.model_has_permissions'),
            'model_id',
            config('permission.column_names.permission_pivot_key')
        );
    }

    public function assignRole(...$roles)
    {
        $tenantId = app()->bound('currentTenant') ? app('currentTenant')->id : null;

        $roles = collect($roles)->flatten()->map(function ($role) {
            return $this->getTenantScopedRole($role);
        })->filter();

        $pivotData = [];
        foreach ($roles as $role) {
            $pivotData[$role->id] = ['tenant_id' => $tenantId];
        }

        $this->roles()->syncWithoutDetaching($pivotData);

        $this->forgetCachedPermissions();

        return $this;
    }

    public function removeRole($role)
    {
        $role = $this->getTenantScopedRole($role);

        $this->roles()->detach($role);

        $this->forgetCachedPermissions();

        return $this;
    }

    public function syncRoles(...$roles)
    {
        $tenantId = app()->bound('currentTenant') ? app('currentTenant')->id : null;

        $roles = collect($roles)->flatten()->map(function ($role) {
            return $this->getTenantScopedRole($role);
        })->filter();

        $pivotData = [];
        foreach ($roles as $role) {
            $pivotData[$role->id] = ['tenant_id' => $tenantId];
        }

        $this->roles()->sync($pivotData);

        $this->forgetCachedPermissions();

        return $this;
    }

    public function hasRole($roles, string $guard = null): bool
    {
        $tenantId = app()->bound('currentTenant') ? app('currentTenant')->id : null;

        if (is_string($roles)) {
            return $this->roles->contains(fn($role) => $role->name === $roles && $role->tenant_id == $tenantId);
        }

        if (is_array($roles)) {
            return collect($roles)->contains(function ($role) use ($tenantId) {
                return $this->roles->contains(fn($r) => $r->name === $role && $r->tenant_id == $tenantId);
            });
        }

        return $roles instanceof Role
        && $this->roles->contains(fn($r) => $r->id === $roles->id && $r->tenant_id == $tenantId);
    }

    public function hasAnyRole(...$roles): bool
    {
        return $this->hasRole($roles);
    }

    public function hasAllRoles($roles): bool
    {
        $roles = is_array($roles) ? $roles : explode('|', $roles);
        return collect($roles)->every(fn($role) => $this->hasRole(trim($role)));
    }

    public function getRoleNames()
    {
        return $this->roles->pluck('name');
    }

    public function givePermissionTo(...$permissions)
    {
        $permissions = collect($permissions)->flatten()->map(function ($permission) {
            return $this->getStoredPermission($permission);
        })->filter();

        $this->permissions()->syncWithoutDetaching($permissions->pluck('id'));

        $this->forgetCachedPermissions();

        return $this;
    }

    public function revokePermissionTo($permission)
    {
        $permission = $this->getStoredPermission($permission);

        $this->permissions()->detach($permission);

        $this->forgetCachedPermissions();

        return $this;
    }

    public function syncPermissions(...$permissions)
    {
        $permissions = collect($permissions)->flatten()->map(function ($permission) {
            return $this->getStoredPermission($permission);
        })->filter();

        $this->permissions()->sync($permissions->pluck('id'));

        $this->forgetCachedPermissions();

        return $this;
    }

    public function hasPermissionTo($permission, $guardName = null): bool
    {
        // print_r($this->getAllPermissions());
        // print_r($permission);
        
        if (is_string($permission)) {
            return $this->getAllPermissions()->contains('name', $permission);
        }

        return $this->getAllPermissions()->contains('id', $permission->id);
    }

    public function can($ability, $arguments = []): bool
    {
        return $this->hasPermissionTo($ability);
    }

    public function getAllPermissions()
    {
        return $this->permissions
            ->merge($this->getPermissionsViaRoles())
            ->sort()
            ->values();
    }

    public function getPermissionsViaRoles()
    {
        return $this->roles->loadMissing('permissions')->pluck('permissions')->flatten()->unique('id');
    }

    public function hasDirectPermission($permission): bool
    {
        if (is_string($permission)) {
            return $this->permissions->contains('name', $permission);
        }

        return $this->permissions->contains('id', $permission->id);
    }

    public function hasAnyPermission(...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermissionTo($permission)) {
                return true;
            }
        }

        return false;
    }

    protected function getTenantScopedRole($role)
    {
        $tenantId = app()->bound('currentTenant') ? app('currentTenant')->id : null;

        if ($role instanceof Role) {
            return $role;
        }

        return Role::where('name', $role)
            ->where('tenant_id', $tenantId)
            ->first();
    }
}
