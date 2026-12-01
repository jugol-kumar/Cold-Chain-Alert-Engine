<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlertRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $presence = $this->isMethod('post') ? ['required'] : ['sometimes', 'required'];
        return [
            'sensor_id' => [ ...$presence, 'integer', Rule::exists('sensors', 'id')->where('tenant_id', $this->user()->tenant_id)],
            'operator' => [...$presence, 'in:>,<'],
            'threshold' => [...$presence, 'numeric'],
            'duration_minutes' => [...$presence, 'integer', 'min:0', 'max:2147483647'],
        ];
    }
}
