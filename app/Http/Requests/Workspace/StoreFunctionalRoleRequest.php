<?php

namespace App\Http\Requests\Workspace;

use App\Models\FunctionalRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFunctionalRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('role_name') && $this->filled('name')) {
            $this->merge(['role_name' => $this->input('name')]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'group_id' => ['required', Rule::exists('groups', 'id')],
            'role_name' => ['required', 'string', 'max:255'],
            'jobdesc' => ['nullable', 'string', 'max:5000'],
            'is_group_admin' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(FunctionalRole::PERMISSIONS)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'role_name.required' => 'Nama jabatan wajib diisi.',
            'group_id.required' => 'Divisi wajib dipilih.',
        ];
    }
}
