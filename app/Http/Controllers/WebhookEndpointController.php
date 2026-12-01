<?php

namespace App\Http\Controllers;

use App\Http\Requests\WebhookEndpointRequest;
use App\Http\Resources\WebhookEndpointResource;
use App\Models\WebhookEndpoint;
use App\Service\WebhookEndpointService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class WebhookEndpointController extends Controller
{
    public function __construct(protected WebhookEndpointService $service)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $request->integer('per_page', 20);

        return WebhookEndpointResource::collection($this->service->getEndpoints($perPage))
            ->additional(['success' => true, 'message' => 'Webhook endpoints retrieved successfully.']);
    }

    public function store(WebhookEndpointRequest $request): WebhookEndpointResource
    {
        $endpoint = $this->service->updateOrCreate($request->validated());

        return WebhookEndpointResource::make($endpoint)
            ->additional(['success' => true, 'message' => 'Webhook endpoint created successfully.']);
    }

    public function show(WebhookEndpoint $webhookEndpoint): WebhookEndpointResource
    {
        return WebhookEndpointResource::make($webhookEndpoint)
            ->additional(['success' => true, 'message' => 'Webhook endpoint retrieved successfully.']);
    }

    public function update(WebhookEndpointRequest $request, WebhookEndpoint $webhookEndpoint): WebhookEndpointResource
    {
        $endpoint = $this->service->updateOrCreate($request->validated(), $webhookEndpoint);

        return WebhookEndpointResource::make($endpoint)
            ->additional(['success' => true, 'message' => 'Webhook endpoint updated successfully.']);
    }

    public function destroy(WebhookEndpoint $webhookEndpoint): Response
    {
        $this->service->delete($webhookEndpoint);

        return response()->noContent();
    }
}
