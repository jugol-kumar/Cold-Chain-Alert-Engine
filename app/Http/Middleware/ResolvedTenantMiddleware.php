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
        \Log::info("yes it's call on middleware");
        $header = $request->header('X-Tenant-ID');

        abort_if($header === null, 400);
        abort_unless($header === (string) $request->user()?->tenant_id, 404);

        $this->tenantContext->set($request->user()->tenant_id);

        try {
            return $next($request);
        } finally {
            $this->tenantContext->clear();
        }
    }
}
