<?php

namespace App\Providers;

use App\Translation\ChargeurTraductions;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Traductions en langues locales saisies par la direction (lot 3), en plus des fichiers lang/.
        $this->app->extend('translation.loader', fn (Loader $fichiers) => new ChargeurTraductions($fichiers));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
