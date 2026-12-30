<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->role?->isAdminPanelRole();
    }

    /**
     * Prepare input before validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('role_name')) {
            $this->merge([
                'role_name' => strtolower(trim((string) $this->input('role_name'))),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Role $role */
        $role = $this->route('role');

        $roleNameRules = ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('roles', 'role_name')->ignore($role->id)];
        if (! $role->isSuperAdmin()) {
            $roleNameRules[] = 'not_in:superadmin';
        }

        return [
            'role_name' => $roleNameRules,
            'display_name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_admin_panel' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(Role::AVAILABLE_PERMISSIONS))],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role_name.required' => 'Kode peran wajib diisi.',
            'role_name.alpha_dash' => 'Kode peran hanya boleh berisi huruf, angka, strip (-), atau underscore (_).',
            'role_name.not_in' => 'Kode peran superadmin disediakan khusus oleh sistem.',
            'role_name.unique' => 'Kode peran sudah terdaftar.',
            'display_name.required' => 'Nama tampilan peran wajib diisi.',
        ];
    }
}
