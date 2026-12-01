<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class WebhookDeliveryAttempt extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $fillable = [
        'webhook_delivery_id', 'webhook_event_id', 'webhook_endpoint_id',
        'attempt_number', 'status', 'response_code', 'error_message', 'next_retry_at',
    ];
}
