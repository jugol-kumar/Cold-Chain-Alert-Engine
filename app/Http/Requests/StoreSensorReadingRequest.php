<?php

namespace App\Http\Requests;

use App\Contexts\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSensorReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $latestAllowed = now()->addMinutes(config('coldchain.readings.max_future_minutes', 5))->toIso8601String();
        return [
            'sensor_id' => ['required', 'string', 'max:100', Rule::exists('sensors', 'external_id')->where('tenant_id', app(TenantContext::class)->id())],
            'value' => ['required', 'numeric'],
            'timestamp' => ['bail', 'required', 'string', 'date', 'before_or_equal:' . $latestAllowed],
        ];
    }
}
