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

            \Log::info("sensor data", $sensor->toArray());

            if ($sensor === null) {
                return;
            }

            $sensorReadings = DB::table('sensor_readings')->insertOrIgnore([
                'tenant_id' => $sensor->tenant_id,
                'sensor_id' => $sensor->id,
                'value' => $value,
                'recorded_at' => $recordedAt,
            ]);

            \Log::info("sensor reading data before return", $sensorReadings->toArray());

            if ($sensorReadings === 0) {
                return;
            }

            \Log::info("sensor reading data", $sensorReadings->toArray());

            Sensor::whereKey($sensor->id)
                ->where(function ($query) use ($recordedAt) {
                    $query->whereNull('last_reading_at')
                        ->orWhere('last_reading_at', '<', $recordedAt);
                })
                ->update(['last_value' => $value, 'last_reading_at' => $recordedAt]);

            $readingAt = CarbonImmutable::parse($recordedAt, 'UTC');

            if ($readingAt->greaterThanOrEqualTo(now()->subMinutes((int)$sensor->offline_after_minutes))) {
                Sensor::whereKey($sensor->id)->update(['is_offline' => false]);
            }

            $this->alertService->executeAlert($sensor, $readingAt);
        });
    }
}
