<?php

namespace App\Http\Requests\Role;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoleRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $roleId = $this->route('id');
        $tenantId = app('currentTenant')->id;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:roles,name,' . $roleId . ',id,tenant_id,' . $tenantId
            ],
        ];
    }

    public function messages()
    {
        return [
            'name.unique' => 'Role with this name already exists.',
        ];
    }
} 