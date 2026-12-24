<?php

namespace App\Http\Requests\Workspace;

use Illuminate\Foundation\Http\FormRequest;

class HandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('period_name') && $this->filled('new_period_name')) {
            $this->merge(['period_name' => $this->input('new_period_name')]);
        }
        if (! $this->filled('successor_email') && $this->filled('email')) {
            $this->merge(['successor_email' => $this->input('email')]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'period_name' => ['required', 'string', 'max:255'],
            'successor_email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'period_name.required' => 'Nama periode baru wajib diisi.',
            'successor_email.required' => 'Email Ketua Umum penerus wajib diisi.',
            'successor_email.email' => 'Format email penerus tidak valid.',
        ];
    }
}
