<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'sensor_api_key' => $this->when(
                isset($this->sensor_api_key_response),
                fn () => $this->sensor_api_key_response
            ),
            'user' => UserResource::make($this->whenLoaded('me')),
        ];
    }
}
