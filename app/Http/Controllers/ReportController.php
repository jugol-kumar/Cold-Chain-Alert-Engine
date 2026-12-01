<?php

namespace App\Http\Controllers;

use App\Http\Resources\AlertResource;
use App\Http\Resources\DeliveryLogResource;
use App\Http\Resources\SensorReadingResource;
use App\Http\Resources\SensorStatusResource;
use App\Models\Sensor;
use App\Service\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReportController extends Controller
{
    public function __construct(protected ReportService $reports)
    {
    }

    public function alerts(Request $request): AnonymousResourceCollection
    {
        $filters = $request->all();
        return AlertResource::collection($this->reports->alertHistory($filters, (int) ($filters['per_page'] ?? 20)))
            ->additional(['success' => true, 'message' => 'Alert history retrieved successfully.']);
    }

    public function sensorStatus(Request $request): AnonymousResourceCollection
    {
        return SensorStatusResource::collection($this->reports->sensorStatus($this->perPage($request)))
            ->additional(['success' => true, 'message' => 'Sensor status retrieved successfully.']);
    }

    public function readings(Request $request, Sensor $sensor): AnonymousResourceCollection
    {
        return SensorReadingResource::collection($this->reports->readings($sensor, $this->perPage($request)))
            ->additional(['success' => true, 'message' => 'Readings retrieved successfully.']);
    }

    public function deliveryLogs(Request $request): AnonymousResourceCollection
    {
        $filters = $request->all();
        return DeliveryLogResource::collection($this->reports->deliveryLogs($filters, (int) ($filters['per_page'] ?? 20)))
            ->additional(['success' => true, 'message' => 'Delivery logs retrieved successfully.']);
    }

    private function perPage(Request $request): int
    {
        return $request->integer('per_page', 20);
    }
}
