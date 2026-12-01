<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebhookDelivery extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'webhook_event_id', 'webhook_endpoint_id', 'status', 'attempt_count',
        'max_attempts', 'last_response_code', 'next_retry_at', 'processing_started_at',
    ];

    protected function casts(): array
    {
        return [
            'next_retry_at' => 'immutable_datetime',
            'processing_started_at' => 'immutable_datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(WebhookEvent::class, 'webhook_event_id');
    }

    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id')->withTrashed();
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(WebhookDeliveryAttempt::class);
    }
}
