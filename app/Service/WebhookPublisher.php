<?php

namespace App\Service;

use App\Contexts\TenantContext;
use App\Jobs\WebhookDeliver;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WebhookPublisher
{
    public function __construct(private TenantContext $context)
    {
    }

    public function publish(string $type, array $data): void
    {
        DB::transaction(function () use ($type, $data) {
            $tenantId = $this->context->id();
            $eventId = 'evt_' . Str::ulid();

            $event = WebhookEvent::create([
                'event_id' => $eventId,
                'type' => $type,
                'payload' => [
                    'id' => $eventId,
                    'type' => $type,
                    'created_at' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
                    'tenant_id' => $tenantId,
                    'data' => $data,
                ],
            ]);

            // শুধু active, আর এই event subscribe করা endpoint
            $endpoints = WebhookEndpoint::where('is_active', true)
                ->whereJsonContains('events', $type)
                ->get();

            foreach ($endpoints as $endpoint) {
                $delivery = WebhookDelivery::create([
                    'webhook_event_id' => $event->id,
                    'webhook_endpoint_id' => $endpoint->id,
                    'status' => 'pending',
                    'max_attempts' => count(config('coldchain.webhooks.retry_delays')) + 1,
                ]);

                // DB commit হওয়ার পরেই job যাবে
                WebhookDeliver::dispatch($tenantId, $delivery->id)
                    ->onQueue('webhooks')
                    ->afterCommit();
            }
        });
    }
}
