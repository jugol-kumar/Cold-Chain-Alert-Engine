<?php

namespace App\Http\Controllers;

use App\Contexts\TenantContext;
use App\Http\Requests\StoreSensorReadingRequest;
use App\Jobs\ProcessSensorReading;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class SensorReadingController extends Controller
{
    public function store(StoreSensorReadingRequest $request, TenantContext $context): JsonResponse
    {
        $data = $request->validated();

        ProcessSensorReading::dispatch(
            $context->id(),
            $data['sensor_id'],
            (float) $data['value'],
            Carbon::parse($data['timestamp'])->utc()->format('Y-m-d H:i:s'),
        )->onQueue('readings');

        return $this->successResponse(message:'Reading accepted.', code: 202);
    }
}
