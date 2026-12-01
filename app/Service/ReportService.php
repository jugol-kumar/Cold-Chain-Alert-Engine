<?php

namespace App\Service;

use App\Models\Alert;
use App\Models\Sensor;
use App\Models\WebhookDeliveryAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\CursorPaginator;

class ReportService
{
    public function alertHistory(array $filters, int $perPage): CursorPaginator
    {
        return Alert::query()
            ->with(['sensor:id,external_id,name,unit', 'rule:id,operator,threshold,duration_minutes'])
            ->when(isset($filters['from']), fn ($q) => $q->where('started_at', '>=', $this->toUtc($filters['from'])))
            ->when(isset($filters['to']), fn ($q) => $q->where('started_at', '<=', $this->toUtc($filters['to'], endOfDay: true)))
            ->when(isset($filters['sensor_id']), fn ($q) => $q->where('sensor_id', $filters['sensor_id']))
            ->when(isset($filters['state']), fn ($q) => $q->where('state', $filters['state']))
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();
    }

    public function sensorStatus(int $perPage): CursorPaginator
    {
        return Sensor::query()
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();
    }

    public function readings(Sensor $sensor, int $perPage): CursorPaginator
    {
        return $sensor->readings()
            ->orderByDesc('recorded_at')
            ->cursorPaginate($perPage)
            ->withQueryString();
    }

    public function deliveryLogs(array $filters, int $perPage): CursorPaginator
    {
        return WebhookDeliveryAttempt::query()
            ->with(['event:id,event_id,type', 'endpoint:id,url'])
            ->when(isset($filters['endpoint_id']), fn ($q) => $q->where('webhook_endpoint_id', $filters['endpoint_id']))
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();
    }

    private function toUtc(string $value, bool $endOfDay = false): CarbonImmutable
    {
        $date = CarbonImmutable::parse($value, 'UTC');
        if ($endOfDay && strlen($value) === 10) {
            $date = $date->endOfDay();
        }
        return $date->utc();
    }
}
