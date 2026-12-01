<?php

namespace App\Jobs\Middleware;

use App\Contexts\TenantContext;
use Closure;

class SetTenantContext
{
    public function __construct(private int $tenantId)
    {
    }

    public function handle(object $job, Closure $next): void
    {
        app(TenantContext::class)->runAs($this->tenantId, fn () => $next($job));
    }
}
