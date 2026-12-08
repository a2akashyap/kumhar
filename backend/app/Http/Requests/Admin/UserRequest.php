<?php

namespace App\Http\Requests\Admin;

use App\Admin\UserGuard;
use App\Http\Requests\Concerns\NormalizesMobile;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    use NormalizesMobile;

    /** Checked before validation, so a forbidden request never sees validation feedback. */
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $this->user()->can('users.manage') && (! $target || UserGuard::canManage($this->user(), $target));
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeMobile();
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/', Rule::unique('users', 'mobile')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['boolean'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $role = Role::with('permissions')->find($this->input('role_id'));
            if (! $role) {
                return;
            }
            // The role must be one this admin is allowed to hand out (blocks granting admin access without being Super Admin).
            if (! UserGuard::assignableRoles($this->user())->contains('id', $role->id)) {
                $validator->errors()->add('role_id', 'You are not allowed to assign this role.');
            }
            if ($role->grantsAdminAccess() && ! $this->input('email')) {
                $validator->errors()->add('email', 'Admin panel users need an email address.');
            }
            $user = $this->route('user');
            if ($user && UserGuard::isLastSuperAdmin($user) && (! $role->isSuperAdmin() || ! $this->boolean('is_active'))) {
                $validator->errors()->add('role_id', 'This is the only active Super Admin. Make someone else Super Admin first.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => 'Enter a valid 10-digit mobile number.',
            'mobile.unique' => 'Another account already uses this mobile number.',
            'email.unique' => 'Another account already uses this email address.',
        ];
    }

    public function attributes(): array
    {
        return ['role_id' => 'role'];
    }
}
