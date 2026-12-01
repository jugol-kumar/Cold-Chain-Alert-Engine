<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlertResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'state' => $this->state,
            'started_at' => $this->started_at,
            'ended_at' => $this->ended_at,
            'trigger_value' => $this->trigger_value,
            'sensor' => $this->whenLoaded('sensor', fn () => [
                'id' => $this->sensor->id,
                'external_id' => $this->sensor->external_id,
                'name' => $this->sensor->name,
                'unit' => $this->sensor->unit,
            ]),
            'rule' => $this->whenLoaded('rule', fn () => [
                'id' => $this->rule->id,
                'operator' => $this->rule->operator,
                'threshold' => $this->rule->threshold,
                'duration_minutes' => $this->rule->duration_minutes,
            ]),
        ];
    }
}
