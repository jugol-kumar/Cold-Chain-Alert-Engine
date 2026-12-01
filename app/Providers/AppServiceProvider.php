<?php

namespace App\Providers;

use App\Contexts\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        RateLimiter::for('readings', function (Request $request) {
            return [
                Limit::perMinute(config('coldchain.readings.max_attempts_per_munit_by_key', 500))->by('key:' . hash('sha256', (string) $request->header('X-Sensor-Key'))),
                Limit::perMinute(config('coldchain.readings.max_attempts_per_munit_by_ip', 1000))->by('ip:' . $request->ip()),
            ];
        });
    }
}
