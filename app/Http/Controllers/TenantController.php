<?php

namespace App\Http\Controllers;

use App\Http\Requests\TenantRequest;
use App\Http\Resources\TenantResource;
use App\Models\Tenant;
use App\Service\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TenantController extends Controller
{
    public function __construct(protected TenantService $tenantService)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $request->input('per_page', 20);
        $tenants = $this->tenantService->getTenants($request->user()->tenant_id, $perPage);

        return TenantResource::collection($tenants)->additional([
            'success' => true,
            'message' => 'Tenants retrieved successfully.',
        ]);
    }

    public function store(TenantRequest $request): JsonResponse
    {
        $tenant = $this->tenantService->create($request->validated());

        return TenantResource::make($tenant)
            ->additional([
                'success' => true,
                'message' => 'Tenant created successfully.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Tenant $tenant): TenantResource
    {
        return TenantResource::make($tenant->load('owner'))->additional([
            'success' => true,
            'message' => 'Tenant retrieved successfully.',
        ]);
    }

    public function update(TenantRequest $request, Tenant $tenant): TenantResource
    {
        $tenant = $this->tenantService->update($tenant, $request->validated());

        return TenantResource::make($tenant)->additional([
            'success' => true,
            'message' => 'Tenant updated successfully.',
        ]);
    }

    public function destroy(Tenant $tenant): Response
    {
        $this->tenantService->delete($tenant);
        return response()->noContent();
    }
}
