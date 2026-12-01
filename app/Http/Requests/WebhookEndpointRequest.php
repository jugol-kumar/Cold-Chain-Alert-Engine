<?php

namespace App\Http\Requests;

use App\Constants\WebhookEvents;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WebhookEndpointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $presence = $this->isMethod('post') ? ['required'] : ['sometimes', 'required'];

        return [
            'url' => [...$presence, 'string', 'max:2048', 'url:http,https'],
            'secret' => [...$presence, 'string', 'max:255'],
            'events' => [...$presence, 'array', 'min:1'],
            'events.*' => ['required', 'string', 'distinct', Rule::in(WebhookEvents::ALL)],
            'is_active' => [...$presence, 'boolean'],
        ];
    }
}
