<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SensorStatusResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'external_id' => $this->external_id,
            'name' => $this->name,
            'location' => $this->location,
            'status' => $this->is_offline ? 'offline' : 'online',
            'latest_reading' => $this->last_reading_at === null ? null : [
                'value' => (float) $this->last_value,
                'unit' => $this->unit,
                'recorded_at' => $this->last_reading_at
            ],
        ];
    }
}
