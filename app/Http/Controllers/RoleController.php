<?php
namespace App\Http\Controllers;

use App\Http\Requests\Role\CreateRoleRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Models\Role;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    use AuthorizesRequests;

    // Get all roles for the authenticated user's current tenant
    public function index(Request $request)
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::get();
        return response()->json([
            'success' => true,
            'data'    => $roles,
        ]);
    }

    // Get a specific role by id for the tenant
    public function show(Request $request, $id)
    {
        $role = Role::findOrFail($id);
        $this->authorize('view', $role);
        
        return response()->json([
            'success' => true,
            'data'    => $role,
        ]);
    }

    // Create a new role for the tenant
    public function store(CreateRoleRequest $request)
    {
        $this->authorize('create', Role::class);
        $data = $request->validated();

        $role = Role::create([
            'name'       => $data['name'],
            'guard_name' => 'web',
        ]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        $role->load('permissions');

        return response()->json([
            'success' => true,
            'data'    => $role,
        ], 201);
    }

    // Update a role (not Owner)
    public function update(UpdateRoleRequest $request, $id)
    {
        $role = Role::findOrFail($id);
        $this->authorize('update', $role);
        $data = $request->validated();

        $role->update(['name' => $data['name']]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        $role->load('permissions');

        return response()->json([
            'success' => true,
            'data'    => $role,
        ]);
    }

    /**
     * Get all available permissions for role assignment.
     */
    public function permissions()
    {
        $this->authorize('viewAny', Role::class);

        $permissions = Permission::all()->groupBy(function ($permission) {
            return explode('_', $permission->name)[0];
        });

        return response()->json([
            'success' => true,
            'data'    => $permissions,
        ]);
    }

    // Delete a role (not Owner)
    public function destroy(Request $request, $id)
    {
        $role = Role::findOrFail($id);
        $this->authorize('delete', $role);
        
        if ($role->users()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete role: users are still assigned to this role.',
            ], 409);
        }
        
        $role->delete();

        return response()->json([
            'success' => true,
            'message' => 'Role deleted successfully.',
        ], 204);
    }
}
