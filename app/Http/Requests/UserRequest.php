<?php

namespace App\Http\Requests;

use App\Constants\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{

    public function authorize(): bool
    {
        return false;
    }

    public function rules(): array
    {
        $isUpdate = in_array($this->method(), ['PUT', 'PATCH', 'put', 'patch']);
        $userId = $this->route('user');
        return [
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'name' => ['required', 'string', 'min:3', 'max:30',],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($userId)],
            'password' => [$isUpdate ? 'nullable' : 'required','string','min:8','max:30', 'same:confirm_password'],
            'role' => ['required', 'string', Rule::in(UserRole::ALL)]
        ];
    }
}
