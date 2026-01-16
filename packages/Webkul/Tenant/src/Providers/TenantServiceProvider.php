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

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'tenant');

        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');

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

        // Register TenantManager as a singleton
        $this->app->singleton(\Webkul\Tenant\Services\TenantManager::class);

        // Register TenantSettings as a singleton
        $this->app->singleton(\Webkul\Tenant\Services\TenantSettings::class, function () {
            $tenantManager = app(\Webkul\Tenant\Services\TenantManager::class);
            return new \Webkul\Tenant\Services\TenantSettings($tenantManager->getTenant());
        });

        // Register tenant instance as a singleton for backward compatibility
        $this->app->singleton('tenant', function () {
            return app(\Webkul\Tenant\Services\TenantManager::class)->getTenant();
        });

        // Extend the Auth manager to add tenant-aware provider
        $this->app->extend('auth', function ($auth) {
            $auth->provider('tenant_aware', function ($app, array $config) {
                return new \Webkul\Tenant\Auth\TenantAwareUserProvider(
                    $app['hash'],
                    $config['model']
                );
            });

            return $auth;
        });
    }
}
