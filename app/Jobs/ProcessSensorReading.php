<?php

namespace App\Jobs;

use App\Jobs\Middleware\SetTenantContext;
use App\Service\SensorReadingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessSensorReading implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 30, 60];

    public function __construct(
        public int $tenantId,
        public string $externalId,
        public float $value,
        public string $recordedAt,
    ) {
    }

    public function middleware(): array
    {
        return [new SetTenantContext($this->tenantId)];
    }

    public function handle(SensorReadingService $readingService): void
    {
        \Log::info("redig data", [
            'tenantId' => $this->tenantId,
            'externalId' => $this->externalId,
            'value' => $this->value,
            'recordedAt' => $this->recordedAt,
        ]);

        $readingService->process($this->externalId, $this->value, $this->recordedAt);
    }
}
