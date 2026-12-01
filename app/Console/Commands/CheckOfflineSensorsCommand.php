<?php

namespace App\Console\Commands;

use App\Contexts\TenantContext;
use App\Models\Sensor;
use App\Models\Tenant;
use App\Service\WebhookPublisher;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CheckOfflineSensorsCommand extends Command
{
    protected $signature = 'sensors:check-offline';

    protected $description = 'Detect offline sensors and publish sensor.offline events';

    public function handle(TenantContext $context, WebhookPublisher $publisher): int
    {
        foreach (Tenant::query()->lazyById() as $tenant) {
            $context->runAs($tenant->id, function () use ($publisher) {
                foreach ($this->overdue()->lazyById(200) as $sensor) {
                    $this->markOffline($sensor, $publisher);
                }
            });
        }

        return self::SUCCESS;
    }

    private function overdue(): Builder
    {
        return Sensor::query()
            ->where('is_offline', false)
            ->whereRaw(
                'coalesce(last_reading_at, created_at) < ?::timestamp - make_interval(mins => offline_after_minutes::int)',
                [now()],
            );
    }

    private function markOffline(Sensor $sensor, WebhookPublisher $publisher): void
    {
        DB::transaction(function () use ($sensor, $publisher) {
            $changed = $this->overdue()
                ->whereKey($sensor->id)
                ->update(['is_offline' => true]);

            if ($changed === 0) {
                return;
            }

            $sensor->refresh();

            $publisher->publish('sensor.offline', [
                'sensor_id' => $sensor->external_id,
                'rule_id' => null,
                'value' => $sensor->last_value === null ? null : (float) $sensor->last_value,
                'threshold' => null,
            ]);
        });
    }
}
