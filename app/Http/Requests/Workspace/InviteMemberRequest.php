<?php

namespace App\Http\Requests\Workspace;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'group_id' => ['required', Rule::exists('groups', 'id')],
            'functional_role_id' => ['nullable', Rule::exists('functional_roles', 'id')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.required' => 'Email anggota wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'group_id.required' => 'Divisi tujuan wajib dipilih.',
            'group_id.exists' => 'Divisi tujuan tidak ditemukan.',
            'functional_role_id.exists' => 'Jabatan fungsional tidak ditemukan.',
        ];
    }
}
