<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed permissions for tenant management
        $permissions = [
            'update_tenant',
            'delete_tenant',

            'view_role',
            'create_role',
            'update_role',
            'delete_role',

            'view_user',
            'create_user',
            'update_user',
            'delete_user',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name'       => $permission,
                'guard_name' => 'web',
            ]);
        }

        // For each tenant, assign all permissions to their owner role and to users with that role
        $tenants        = Tenant::all();
        $allPermissions = Permission::all();

        foreach ($tenants as $tenant) {
            // Get the owner role for this tenant
            $ownerRole = Role::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('is_owner', true)
                ->first();

            if ($ownerRole) {
                // Assign all permissions to the owner role for this tenant
                $ownerRole->syncPermissions($allPermissions);

                // Get all users with this owner role for this tenant
                $usersWithOwnerRole = $ownerRole->users()->wherePivot('tenant_id', $tenant->id)->get();

                foreach ($usersWithOwnerRole as $user) {
                    // Assign all permissions to the user for this tenant
                    $user->syncPermissions($allPermissions);
                }
            }
        }
    }
}
