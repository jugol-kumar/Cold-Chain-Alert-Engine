<?php

namespace App\Jobs;

use App\Jobs\Middleware\SetTenantContext;
use App\Models\WebhookDelivery;
use App\Service\WebhookSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Redis;

class WebhookDeliver implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 20;

    public function __construct(public int $tenantId, public int $deliveryId)
    {
    }

    public function middleware(): array
    {
        return [new SetTenantContext($this->tenantId)];
    }

    public function handle(WebhookSender $sender): void
    {
        $delivery = WebhookDelivery::find($this->deliveryId);

        if ($delivery === null) {
            return;
        }

        Redis::funnel('webhook-endpoint:' . $delivery->webhook_endpoint_id)
            ->limit(config('coldchain.webhooks.max_concurrency_per_endpoint'))
            ->releaseAfter(30)
            ->block(0)
            ->then(
                fn () => $sender->send($this->deliveryId),
                fn () => self::dispatch($this->tenantId, $this->deliveryId)
                    ->onQueue('webhooks')
                    ->delay(now()->addSeconds(5)),
            );
    }
}
