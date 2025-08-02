<?php

namespace App\Http\Requests\Role;

use Illuminate\Foundation\Http\FormRequest;

class CreateRoleRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $tenantId = app('currentTenant')->id;
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:roles,name,NULL,id,tenant_id,' . $tenantId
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