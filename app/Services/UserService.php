<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class UserService
{
    /**
     * Create a new user without password and assign to tenant
     */
    public function createUserForTenant(array $data, $tenant): array
    {
        return DB::transaction(function () use ($data, $tenant) {
            // Create user with a temporary password (will be reset)
            $user = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => Hash::make(Str::random(16)), // Temporary password
            ]);

            $tenant->users()->attach($user->id);

            if (! empty($data['roles'])) {
                $roles = Role::whereIn('name', $data['roles'])->get();
                $user->assignRole($roles);
            }

            // Generate password reset token
            $token = Password::createToken($user);
            $user->load('roles');

            return [
                'user' => $user,
                'passwordResetToken' => $token
            ];
        });
    }

    /**
     * Add existing user to tenant
     */
    public function addUserToTenant(string $email, array $roles, $tenant): User
    {
        return DB::transaction(function () use ($email, $roles, $tenant) {
            $user       = User::where('email', $email)->first();
            $roleModels = Role::whereIn('name', $roles)->get()->keyBy('name');

            $tenant->users()->attach($user->id);
            $user->assignRole($roleModels->values());

            $user->load('roles');
            return $user;
        });
    }

    /**
     * Update user roles
     */
    public function updateUserRoles(User $user, array $roles): User
    {
        return DB::transaction(function () use ($user, $roles) {
            $roleModels = Role::whereIn('name', $roles)->get();
            $user->syncRoles($roleModels);

            return $user->load('roles');
        });
    }

    /**
     * Remove user from tenant
     */
    public function removeUserFromTenant(User $user, $tenant): bool
    {
        return DB::transaction(function () use ($user, $tenant) {
            return $tenant->users()->detach($user->id);
        });
    }

}
