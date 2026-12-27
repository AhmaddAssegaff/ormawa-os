<?php

namespace App\Http\Requests\Workspace;

use App\Models\Attachment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', Rule::in(Attachment::CATEGORIES)],
            'visibility' => ['required', Rule::in(Attachment::VISIBILITIES)],
            'group_id' => ['required', Rule::exists('groups', 'id')],
            'file' => ['required', 'file', 'max:51200'],
            'access_level' => ['nullable', Rule::in(['view', 'edit'])],
            'grant_group_ids' => ['nullable', 'array'],
            'grant_group_ids.*' => [Rule::exists('groups', 'id')],
            'grant_role_ids' => ['nullable', 'array'],
            'grant_role_ids.*' => [Rule::exists('functional_roles', 'id')],
            'grant_user_ids' => ['nullable', 'array'],
            'grant_user_ids.*' => [Rule::exists('users', 'id')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama dokumen wajib diisi.',
            'visibility.required' => 'Hak akses dokumen wajib dipilih.',
            'file.required' => 'Berkas dokumen wajib diunggah.',
            'file.max' => 'Ukuran berkas maksimal 50 MB.',
        ];
    }
}
