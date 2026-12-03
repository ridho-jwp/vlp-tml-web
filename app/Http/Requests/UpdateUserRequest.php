<?php

namespace App\Http\Requests;

use App\Models\M_Role;
use App\Models\M_User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->boolean('module_access_configured') && ! $this->exists('module_access')) {
            $this->merge(['module_access' => []]);
        }

        if ($this->boolean('module_actions_configured') && ! $this->exists('module_actions')) {
            $this->merge(['module_actions' => []]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->hasRole('superadmin') ?? false;
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user instanceof M_User ? $user->id : null),
            ],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
            'module_access_configured' => ['required', 'accepted'],
            'module_access' => ['present', 'array'],
            'module_access.*' => ['string', 'distinct', 'exists:permissions,slug'],
            'module_actions_configured' => ['required', 'accepted'],
            'module_actions' => ['present', 'array'],
            'module_actions.*' => ['array'],
            'module_actions.*.create' => ['sometimes', 'boolean'],
            'module_actions.*.update' => ['sometimes', 'boolean'],
            'module_actions.*.delete' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $role = M_Role::with('permissions')->find($this->input('role_id'));
            $allowedSlugs = $role?->permissions->pluck('slug')->all() ?? [];

            foreach ($this->input('module_access', []) as $moduleSlug) {
                if (! in_array($moduleSlug, $allowedSlugs, true)) {
                    $validator->errors()->add(
                        'module_access',
                        'Akses modul harus termasuk dalam hak akses role yang dipilih.'
                    );

                    return;
                }
            }

            foreach (array_keys($this->input('module_actions', [])) as $moduleSlug) {
                if (! in_array($moduleSlug, $allowedSlugs, true)) {
                    $validator->errors()->add(
                        'module_actions',
                        'Izin aksi harus termasuk dalam hak akses role yang dipilih.'
                    );

                    return;
                }

                $invalidActions = array_diff(
                    array_keys($this->input("module_actions.{$moduleSlug}", [])),
                    ['create', 'update', 'delete']
                );

                if ($invalidActions !== []) {
                    $validator->errors()->add('module_actions', 'Jenis izin aksi tidak valid.');

                    return;
                }
            }
        });
    }
}
