<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SensorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'external_id' => $this->external_id,
            'name' => $this->name,
            'location' => $this->location,
            'unit' => $this->unit,
            'offline_after_minutes' => $this->offline_after_minutes,
            'last_value' => $this->last_value,
            'last_reading_at' => $this->last_reading_at,
            'is_offline' => $this->is_offline,
            'created_at' => $this->created_at
        ];
    }
}
