<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    use BelongsToTenant;

    protected $fillable = ['event_id', 'type', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
