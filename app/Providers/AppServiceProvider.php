<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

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
        Paginator::useBootstrapFive();

        if (app()->environment('production') || str_contains(request()->getHost(), 'ngrok') || str_contains(request()->getHost(), 'devtunnels.ms')) {
            URL::forceScheme('https');
        }
    }
}
