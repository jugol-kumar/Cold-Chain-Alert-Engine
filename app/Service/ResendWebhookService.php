<?php

namespace App\Service;

use App\Jobs\WebhookDeliver;
use App\Models\WebhookDelivery;

class ResendWebhookService
{
    public function resend(WebhookDelivery $delivery): void
    {
        $endpoint = $delivery->endpoint;

        abort_if($endpoint->trashed() || ! $endpoint->is_active, 409);

        $updated = WebhookDelivery::whereKey($delivery->id)
            ->whereIn('status', ['success', 'failed'])
            ->update([
                'status' => 'pending',
                'max_attempts' => $delivery->attempt_count + count(config('coldchain.webhooks.retry_delays')) + 1,
                'next_retry_at' => null,
            ]);

        abort_if($updated === 0, 409);
        WebhookDeliver::dispatch($delivery->tenant_id, $delivery->id)->onQueue('webhooks');
    }
}
