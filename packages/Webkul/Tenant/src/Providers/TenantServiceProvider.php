<?php

namespace Webkul\Tenant\Providers;

use Illuminate\Support\ServiceProvider;

class TenantServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'tenant');

        $this->publishes([
            dirname(__DIR__).'/Config/tenant.php' => config_path('tenant.php'),
        ]);
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/tenant.php',
            'tenant'
        );

        // Register tenant instance as a singleton
        $this->app->singleton('tenant', function () {
            return null;
        });
    }
}
