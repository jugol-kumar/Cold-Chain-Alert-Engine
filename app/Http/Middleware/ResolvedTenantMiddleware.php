<?php

namespace App\Http\Middleware;

use App\Contexts\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolvedTenantMiddleware
{
    public function __construct(protected TenantContext $tenantContext)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('X-Tenant-ID');

        abort_if($header === null, 404, message: "Tenant information not found!");
        abort_unless($header === (string) $request->user()?->tenant_id, 404);
        \Log::info($header);
        $this->tenantContext->set($request->user()->tenant_id);

        try {
            return $next($request);
        } finally {
            $this->tenantContext->clear();
        }
    }
}
