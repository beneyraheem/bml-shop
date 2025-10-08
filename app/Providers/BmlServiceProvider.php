<?php

namespace App\Providers;

use App\Services\BmlConnectService;
use Illuminate\Support\ServiceProvider;

class BmlServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(BmlConnectService::class, function ($app) {
            return new BmlConnectService(
                apiKey: config('services.bml.api_key'),
                clientId: config('services.bml.client_id'),
                baseUrl: config('services.bml.base_url')
            );
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
