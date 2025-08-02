<?php

namespace App\Http\Requests\User;

use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CreateDelegateAccessUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],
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

    public function messages()
    {
        return [
            'name.required' => 'Name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please provide a valid email address.',
            'email.unique' => 'This email address is already registered.',
            'roles.required' => 'Roles are required.',
            'roles.array' => 'Roles must be an array.',
            'roles.*.exists' => 'One or more selected roles do not exist.',
        ];
    }
} 