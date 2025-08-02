<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\CreateDelegateAccessUserRequest;
use App\Http\Requests\User\DelegateAccessUserRequest;
use App\Http\Requests\User\ExistsUserRequest;
use App\Http\Requests\User\UpdateProfileUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Mail\NewUserAccessDelegatedMail;
use App\Mail\UserAddedToTenantMail;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private UserService $userService
    ) {}

    /**
     * Get all users for the current tenant
     */
    public function index()
    {
        // $this->authorize('viewAny', User::class);

        $currentTenant = app('currentTenant');
        $users         = $currentTenant->users()->with('roles')->get();

        return response()->json([
            'success' => true,
            'data'    => $users,
        ]);
    }

    /**
     * Check if a user exists by email address
     */
    public function exists(ExistsUserRequest $request)
    {
        $this->authorize('checkExists', User::class);

        $data = $request->validated();
        $user = User::select('name', 'email')
            ->where('email', $data['email'])
            ->first();

        return response()->json([
            'success' => true,
            'data'    => [
                'exists' => $user !== null,
                'user'   => $user,
            ],
        ]);
    }

    /**
     * Add an existing user to the current tenant with specified roles
     */
    public function delegateAccess(DelegateAccessUserRequest $request)
    {
        $this->authorize('delegateAccess', User::class);

        $data          = $request->validated();
        $currentTenant = app('currentTenant');

        $user = $this->userService->addUserToTenant($data['email'], $data['roles'], $currentTenant);

        // Send email notification to the user about being added to the tenant with roles
        Mail::to($user->email)->send(new UserAddedToTenantMail($user, $currentTenant->name, $data['roles']));

        return response()->json([
            'success' => true,
            'message' => 'Access Delegated to the User successfully. An email also has been sent to the user.',
            'data'    => $user,
        ], 201);
    }

    /**
     * Create a new user for the current tenant
     */
    public function createDelegateAccess(CreateDelegateAccessUserRequest $request)
    {
        $this->authorize('delegateAccess', User::class);

        $data          = $request->validated();
        $currentTenant = app('currentTenant');

        $result             = $this->userService->createUserForTenant($data, $currentTenant);
        $user               = $result['user'];
        $passwordResetToken = $result['passwordResetToken'];

        // Send email notification to the new user with password reset link
        Mail::to($user->email)->send(new NewUserAccessDelegatedMail($user, $currentTenant->name, $data['roles'], $passwordResetToken));

        return response()->json([
            'success' => true,
            'message' => 'User created successfully. A password setup email has been sent to the user.',
            'data'    => $user,
        ], 201);
    }

    /**
     * revoke access from a user
     */
    public function revokeAccess($id)
    {
        $currentTenant = app('currentTenant');
        $user          = $currentTenant->users()->findOrFail($id);

        $this->authorize('revokeAccess', $user);

        // Remove user from tenant (but don't delete the user globally)
        $this->userService->removeUserFromTenant($user, $currentTenant);

        return response()->json([
            'success' => true,
            'message' => 'User removed from tenant successfully.',
        ]);
    }

    /**
     * Update user roles for the current tenant
     */
    public function updateRole(UpdateUserRequest $request, $id)
    {
        $currentTenant = app('currentTenant');
        $user          = $currentTenant->users()->findOrFail($id);

        $this->authorize('updateRole', $user);

        $data = $request->validated();

        // Update user roles using the service
        $updatedUser = $this->userService->updateUserRoles($user, $data['roles']);

        return response()->json([
            'success' => true,
            'message' => 'User roles updated successfully.',
            'data'    => $updatedUser,
        ]);
    }


    /***************************************************************/
    /********************Everyone can call these********************/
    /***************************************************************/

    /**
     * Get current user's profile
     */
    public function myProfile()
    {
        // Eager load roles with tenant_id in pivot, and tenants
        $user = auth()->user()->load('tenants');

        $tenants = $user->tenants->map(function ($tenant) use ($user) {
            // Set the current tenant context
            app()->instance('currentTenant', $tenant);

            // Reload roles for this tenant context
            $roles = $user->fresh()->roles;

            $tenantWithRoles = $tenant->toArray();
            $tenantWithRoles['roles'] = $roles;
            return $tenantWithRoles;
        });

        app()->forgetInstance('currentTenant');
        // You cannot directly overwrite the 'tenants' relationship property on the Eloquent model instance,
        // because Eloquent manages relationship properties using magic methods (__get, __set) and caches the relationship.
        // Assigning to $user->tenants will not persist or reflect in the serialized output as expected.
        // To override the tenants key in the output, you can use setRelation:
        $user->setRelation('tenants', $tenants);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
            ],
        ]);
    }

    /**
     * Update current user's profile
     */
    public function updateProfile(UpdateProfileUserRequest $request)
    {
        $user = auth()->user();
        $data = $request->validated();

        // Update user data efficiently
        $updateData = [
            'name'  => $data['name'],
        ];

        if (isset($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        $user->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data'    => $user,
        ]);
    }

    /**
     * Logout current user
     */
    public function logout()
    {
        $user = auth()->user();
        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }
}
