<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('owner_email'))) {
            $this->merge(['owner_email' => trim(strtolower($this->input('owner_email')))]);
        }
    }

    public function rules(): array
    {
        $rules = [
            'company_name' => ['required', 'string', 'max:255'],
        ];

        if ($this->isMethod('post')) {
            $rules = [
                ...$rules,
                'owner_name' => ['required', 'string', 'max:255'],
                'owner_email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'owner_password' => ['required', 'string', 'min:6', 'max:8', 'same:password_confirmation'],
            ];
        }

        return $rules;
    }
}
