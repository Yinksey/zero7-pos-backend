<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('upload-service', function ($request) {

            $service = $request->attributes->get('service_id') ?? 'unknown';

            return match ($service) {
                'easyget' => [
                    Limit::perMinute(200)->by($service),
                    Limit::perSecond(20)->by($service),
                ],
                default => [
                    Limit::perMinute(20)->by($service),
                    Limit::perSecond(5)->by($service),
                ],
            };
        });
    }
}
