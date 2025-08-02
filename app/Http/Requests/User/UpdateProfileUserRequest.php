<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $user = auth()->user();

        return [
            'name'     => 'required|string|max:255',
            'password' => 'sometimes|string|min:8|confirmed',
        ];
    }

    public function messages()
    {
        return [
            'name.required'      => 'Name is required.',
            'name.string'        => 'Name must be a string.',
            'name.max'           => 'Name cannot exceed 255 characters.',
            'password.string'    => 'Password must be a string.',
            'password.min'       => 'Password must be at least 8 characters long.',
            'password.confirmed' => 'Password confirmation does not match.',
        ];
    }
}
