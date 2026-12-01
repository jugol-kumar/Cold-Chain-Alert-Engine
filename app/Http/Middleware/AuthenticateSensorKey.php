<?php

namespace App\Http\Middleware;

use App\Contexts\TenantContext;
use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class AuthenticateSensorKey
{
    public function __construct(private TenantContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) $request->header('X-Sensor-Key');

        $tenant = empty($key) ? null : Tenant::where('sensor_api_key', hash('sha256', $key))->first();
        abort_if($tenant === null, 401, 'Invalid sensor API key.');
        $this->context->set($tenant->id);

        try {
            return $next($request);
        } finally {
            $this->context->clear();
        }
    }
}
