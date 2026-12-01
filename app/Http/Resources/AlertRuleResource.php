<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlertRuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sensor_id' => $this->sensor_id,
            'operator' => $this->operator,
            'threshold' => $this->threshold,
            'duration_minutes' => $this->duration_minutes,
            'state' => $this->state,
            'created_at' => $this->created_at
        ];
    }
}
