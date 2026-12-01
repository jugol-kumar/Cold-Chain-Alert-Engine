<?php

namespace App\Console\Commands;

use App\Contexts\TenantContext;
use App\Jobs\WebhookDeliver;
use App\Models\Tenant;
use App\Models\WebhookDelivery;
use Illuminate\Console\Command;

class RetryWebhookCommand extends Command
{
    protected $signature = 'webhooks:retry';

    protected $description = 'Re-queue stuck webhook deliveries';

    public function handle(TenantContext $context): int
    {
        foreach (Tenant::query()->lazyById() as $tenant) {
            $context->runAs($tenant->id, function () use ($tenant) {
                WebhookDelivery::where('status', 'sending')
                    ->where('processing_started_at', '<', now()->subMinutes(2))
                    ->update(['status' => 'retrying', 'next_retry_at' => now()->subMinutes(2)]);

                WebhookDelivery::where(function ($query) {
                    $query->where(fn ($q) => $q->where('status', 'pending')
                        ->where('updated_at', '<', now()->subMinute()))
                        ->orWhere(fn ($q) => $q->where('status', 'retrying')
                            ->where('next_retry_at', '<', now()->subMinute()));
                })->chunkById(200, function ($deliveries) use ($tenant) {
                    foreach ($deliveries as $delivery) {
                        WebhookDeliver::dispatch($tenant->id, $delivery->id)->onQueue('webhooks');
                    }
                });
            });
        }

        return self::SUCCESS;
    }
}
