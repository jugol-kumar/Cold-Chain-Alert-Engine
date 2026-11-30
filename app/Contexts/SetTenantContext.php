<?php

namespace App\Contexts;

use Closure;

readonly class SetTenantContext
{
    public function __construct(private int $tenantId)
    {
    }

    public function handle(object $job, Closure $next): void
    {
        app(TenantContext::class)->runAs($this->tenantId, fn() => $next($job));
    }
}
