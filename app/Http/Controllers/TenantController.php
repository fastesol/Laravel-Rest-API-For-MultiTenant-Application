<?php
namespace App\Http\Controllers;

use App\Http\Requests\Tenant\CreateTenantRequest;
use App\Http\Requests\Tenant\UpdateTenantRequest;
use App\Models\Role;
use App\Models\Tenant;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

class TenantController extends Controller
{
    use AuthorizesRequests;

    // Get all tenants for the authenticated user
    public function index()
    {
        $this->authorize('viewAny', Tenant::class);

        $user    = Auth::user();
        $tenants = $user->tenants()->get();

        return response()->json([
            'success' => true,
            'data'    => $tenants,
        ]);
    }

    // Create a new tenant and attach to the authenticated user
    public function store(CreateTenantRequest $request)
    {
        $this->authorize('create', Tenant::class);

        $data = $request->validated();
        $user = Auth::user();

        $tenant = DB::transaction(function () use ($data, $user) {
            $tenant = Tenant::create(['name' => $data['name']]);
            
            // Set Tenant context to make future requests tenant-aware
            app()->instance('currentTenant', $tenant);

            $tenant->users()->attach($user->id);

            // Create default Owner role for this tenant
            $ownerRole = Role::create([
                'name'       => 'Owner',
                'tenant_id'  => $tenant->id,
                'guard_name' => 'web',
                'is_owner'   => true,
            ]);

            // Assign all permissions to the Owner role
            $ownerRole->givePermissionTo(Permission::all());

            // Assign Owner role to the user for this tenant
            $user->assignRole($ownerRole);

            return $tenant;
        });

        return response()->json([
            'success' => true,
            'data'    => $tenant,
        ], 201);
    }

    // Update a tenant (only if the user is attached to it)
    public function update(UpdateTenantRequest $request, $id)
    {
        $tenant = Tenant::findOrFail($id);
        $this->authorize('update', $tenant);

        $data = $request->validated();
        $tenant->update(['name' => $data['name']]);

        return response()->json([
            'success' => true,
            'data'    => $tenant,
        ]);
    }

    // Delete a tenant (only if the user is attached to it)
    public function destroy($id)
    {
        $tenant = Tenant::findOrFail($id);
        $this->authorize('delete', $tenant);

        // Soft Delete the tenant
        $tenant->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tenant deleted successfully.',
        ], 204);
    }
}
