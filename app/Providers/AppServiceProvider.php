<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // External ticket submissions: limited per API key and client IP.
        RateLimiter::for('ticket-api', function (Request $request) {
            $apiKey = $request->attributes->get('api_key');

            // Integration keys opening tickets get the integration allowance.
            if ($apiKey?->isIntegration()) {
                return Limit::perMinute(config('tickets.api.integration_rate_limit_per_minute'))
                    ->by('key:'.$apiKey->id);
            }

            $key = $apiKey?->id ?? 'none';

            return Limit::perMinute(config('tickets.api.rate_limit_per_minute'))
                ->by($key.'|'.$request->ip());
        });

        // Integration endpoints: limited per integration key.
        RateLimiter::for('integration-api', function (Request $request) {
            $key = $request->attributes->get('api_key')?->id;

            return Limit::perMinute(config('tickets.api.integration_rate_limit_per_minute'))
                ->by($key ? 'key:'.$key : 'ip:'.$request->ip());
        });
    }
}
