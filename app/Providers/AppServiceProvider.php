<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
        // TODO: Implement tenant context resolution (e.g., from subdomain, header, or session)
        // app()->instance('currentTenant', $tenant);

        if (config('app.debug')) {
            DB::listen(function ($query) {
                Log::info('SQL: ' . $query->sql);
                Log::info('Bindings: ', $query->bindings);
                Log::info('Time: ' . $query->time . ' ms');
            });
        }
    }
}
