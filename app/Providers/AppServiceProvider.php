<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        // Detrás del proxy de Railway los enlaces y recursos deben generarse con https.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
