<?php

namespace App\Providers;

use App\Contracts\MapsProvider;
use App\Domain\Maps\NigeriaMapsProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MapsProvider::class, NigeriaMapsProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
