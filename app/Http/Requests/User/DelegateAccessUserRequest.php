<?php

namespace App\Http\Requests\User;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DelegateAccessUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'email'   => 'required|email|exists:users,email',
            'roles'   => 'required|array',
            'roles.*' => 'exists:roles,name',
        ];
    }

    public function withValidator(Validator $validator)
    {
        $validator->after(function ($validator) {
            $this->validateOwnerRole($validator);
            $this->validateUserNotInTenant($validator);
        });
    }

    protected function validateOwnerRole($validator)
    {
        $roles = $this->input('roles');
        $currentTenant = app('currentTenant');

        // Check if any of the roles being assigned is an owner role
        $ownerRoles = Role::whereIn('name', $roles)
            ->where('is_owner', true)
            ->exists();

        if ($ownerRoles) {
            // Check if an owner already exists for this tenant
            $existingOwner = $currentTenant->users()
                ->whereHas('roles', function ($query) {
                    $query->where('is_owner', true);
                })
                ->exists();

            if ($existingOwner) {
                $validator->errors()->add('roles', 'Cannot assign owner role. An owner already exists for this tenant.');
            }
        }
    }

    protected function validateUserNotInTenant($validator)
    {
        $email = $this->input('email');
        $currentTenant = app('currentTenant');

        // Check if user is already in this tenant using a single query
        $userExists = $currentTenant->users()
            ->where('email', $email)
            ->exists();

        if ($userExists) {
            $validator->errors()->add('email', 'User has already access to this tenant. Although you can update their roles');
        }
    }

    public function messages()
    {
        return [
            'email.required' => 'Email is required.',
            'email.email'    => 'Please provide a valid email address.',
            'email.exists'   => 'User with this email does not exist.',
            'roles.required' => 'Roles are required.',
            'roles.array'    => 'Roles must be an array.',
            'roles.*.exists' => 'One or more selected roles do not exist.',
        ];
    }
}
