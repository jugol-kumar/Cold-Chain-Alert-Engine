<?php

namespace App\Http\Controllers;

use App\Http\Requests\SensorRequest;
use App\Http\Resources\SensorResource;
use App\Models\Sensor;
use App\Service\SensorService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SensorController extends Controller
{
    public function __construct(protected SensorService $sensorService)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage =  $request->integer('per_page', 20);
        return SensorResource::collection($this->sensorService->getSensors($perPage))
            ->additional([
                'success' => true,
                'message' => 'Sensors retrieved successfully.'
            ]);
    }

    public function store(SensorRequest $request): SensorResource
    {
        $sensor = $this->sensorService->updateOrCreate($request->validated());

        return SensorResource::make($sensor)
            ->additional(['success' => true, 'message' => 'Sensor created successfully.']);
    }

    public function show(Sensor $sensor): SensorResource
    {
        return SensorResource::make($sensor)
            ->additional(['success' => true, 'message' => 'Sensor retrieved successfully.']);
    }

    public function update(SensorRequest $request, Sensor $sensor): SensorResource
    {
        $sensor = $this->sensorService->updateOrCreate($request->validated(), $sensor);
        return SensorResource::make($sensor)
            ->additional(['success' => true, 'message' => 'Sensor updated successfully.']);
    }

    public function destroy(Sensor $sensor): Response
    {
        $this->sensorService->delete($sensor);
        return response()->noContent();
    }
}
