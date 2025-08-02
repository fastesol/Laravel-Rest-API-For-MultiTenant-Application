<?php

namespace App\Http\Requests\User;

use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $userId = $this->route('id');
        
        return [
            'roles' => [
                'required',
                'array',
            ],
            'roles.*' => [
                'exists:roles,name',
            ],
        ];
    }

    public function withValidator(Validator $validator)
    {
        $validator->after(function ($validator) {
            $this->validateOwnerRole($validator);
        });
    }

    protected function validateOwnerRole($validator)
    {
        $roles = $this->input('roles');
        $currentTenant = app('currentTenant');
        $userId = $this->route('id');

        // Get the current user being updated
        $user = $currentTenant->users()->find($userId);
        if (!$user) {
            return;
        }

        // Check if the user currently has an owner role
        $userHasOwnerRole = $user->roles()
            ->where('is_owner', true)
            ->exists();

        // Check if any of the new roles being assigned is an owner role
        $newOwnerRoles = Role::whereIn('name', $roles)
            ->where('is_owner', true)
            ->get();

        // If user currently has owner role but new roles don't include owner role
        if ($userHasOwnerRole && $newOwnerRoles->isEmpty()) {
            $validator->errors()->add('roles', 'Cannot remove owner role from a user.');
            return;
        }

        // If trying to assign owner role, check if another owner already exists
        if ($newOwnerRoles->isNotEmpty()) {
            // Check if an owner already exists for this tenant (excluding the current user)
            $existingOwner = $currentTenant->users()
                ->where('users.id', '!=', $userId)
                ->whereHas('roles', function ($query) {
                    $query->where('is_owner', true);
                })
                ->exists();

            if ($existingOwner) {
                $validator->errors()->add('roles', 'Cannot assign owner role. An owner already exists for this tenant.');
            }
        }
    }

    public function messages()
    {
        return [
            'roles.array' => 'The roles field must be an array.',
            'roles.required' => 'The roles field is required.',
            'roles.*.exists' => 'One or more of the selected roles are invalid.',
        ];
    }
} 