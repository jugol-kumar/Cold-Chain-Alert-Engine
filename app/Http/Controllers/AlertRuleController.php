<?php

namespace App\Http\Controllers;

use App\Http\Requests\AlertRuleRequest;
use App\Http\Resources\AlertRuleResource;
use App\Models\AlertRule;
use App\Service\AlertRuleService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AlertRuleController extends Controller
{
    public function __construct(protected AlertRuleService $alertRuleService)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $request->integer('per_page', 20);

        return AlertRuleResource::collection($this->alertRuleService->getRules($perPage))
            ->additional(['success' => true, 'message' => 'Alert rules retrieved successfully.']);
    }

    public function store(AlertRuleRequest $request): AlertRuleResource
    {
        $alertRule = $this->alertRuleService->updateOrCreate($request->validated());

        return AlertRuleResource::make($alertRule)
            ->additional(['success' => true, 'message' => 'Alert rule created successfully.']);
    }

    public function show(AlertRule $alertRule): AlertRuleResource
    {
        return AlertRuleResource::make($alertRule)
            ->additional(['success' => true, 'message' => 'Alert rule retrieved successfully.']);
    }

    public function update(AlertRuleRequest $request, AlertRule $alertRule): AlertRuleResource
    {
        $alertRule = $this->alertRuleService->updateOrCreate($request->validated(), $alertRule);

        return AlertRuleResource::make($alertRule)
            ->additional(['success' => true, 'message' => 'Alert rule updated successfully.']);
    }

    public function destroy(AlertRule $alertRule): Response
    {
        $this->alertRuleService->delete($alertRule);
        return response()->noContent();
    }
}
