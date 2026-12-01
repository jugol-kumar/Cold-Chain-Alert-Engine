<?php

namespace App\Service;

use App\Models\Sensor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SensorReadingService
{
    public function __construct(private AlertService $alertService)
    {
    }

    public function process(string $externalId, float $value, string $recordedAt): void
    {
        DB::transaction(function () use ($externalId, $value, $recordedAt) {
             $sensor = Sensor::where('external_id', $externalId)
                ->lockForUpdate()
                ->first();

            if ($sensor === null) {
                return;
            }

            $inserted = DB::table('sensor_readings')->insertOrIgnore([
                'tenant_id' => $sensor->tenant_id,
                'sensor_id' => $sensor->id,
                'value' => $value,
                'recorded_at' => $recordedAt,
            ]);

            if ($inserted === 0) {
                return;
            }

            Sensor::whereKey($sensor->id)
                ->where(function ($query) use ($recordedAt) {
                    $query->whereNull('last_reading_at')
                        ->orWhere('last_reading_at', '<', $recordedAt);
                })
                ->update(['last_value' => $value, 'last_reading_at' => $recordedAt]);

            $this->alertService->executeAlert($sensor, CarbonImmutable::parse($recordedAt, 'UTC'));
        });
    }
}
