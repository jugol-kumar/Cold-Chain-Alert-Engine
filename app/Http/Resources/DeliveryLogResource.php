<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'delivery_id' => $this->webhook_delivery_id, // resend-এ লাগবে
            'event_id' => $this->event->event_id,
            'event_type' => $this->event->type,
            'endpoint' => [
                'id' => $this->endpoint->id,
                'url' => $this->endpoint->url,
            ],
            'status' => $this->status,
            'response_code' => $this->response_code,
            'attempt_count' => $this->attempt_number,
            'next_retry_at' => $this->next_retry_at?->format('Y-m-d H:i:s'),
            'error_message' => $this->error_message,
            'attempted_at' => $this->created_at?->format('Y-m-d H:i:s')
        ];
    }
}
