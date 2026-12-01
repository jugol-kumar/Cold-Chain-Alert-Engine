<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SensorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $presence = $this->isMethod('post') ? ['required'] : ['sometimes', 'required'];
        return [
            'external_id' => [
                ...$presence, 'string', 'max:100',
                Rule::unique('sensors', 'external_id')
                    ->where('tenant_id', $this->user()->tenant_id)
                    ->ignore($this->route('sensor'))
            ],
            'name' => [...$presence, 'string', 'max:255'],
            'location' => [...$presence, 'string', 'max:255'],
            'unit' => ['sometimes', 'required', 'string', 'max:10'],
            'offline_after_minutes' => [...$presence, 'integer', 'min:1'],
        ];
    }
}
