<?php

namespace App\Http\Requests;

use App\Models\M_Role;
use Illuminate\Foundation\Http\FormRequest;

class SyncRolePermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->route('role');

        return ($this->user()?->hasRole('superadmin') ?? false)
            && $role instanceof M_Role
            && $role->slug !== 'superadmin';
    }

    public function rules(): array
    {
        return [
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ];
    }
}
