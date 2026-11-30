<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        // Paginación propia (en español y con el estilo de KusiMikuy).
        Paginator::defaultView('vendor.pagination.kusimikuy');

        // Detrás del proxy de Railway los enlaces y recursos deben generarse con https.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
