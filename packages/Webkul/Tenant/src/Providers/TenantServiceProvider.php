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

        // Register console commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Webkul\Tenant\Console\Commands\MigrateToMultiTenant::class,
                \Webkul\Tenant\Console\Commands\VerifyMigration::class,
            ]);
        }

        // Register usage tracking observers if enabled
        if (config('tenant.usage_tracking.enabled', true)) {
            $this->registerUsageObservers();
        }
    }

    /**
     * Register model observers for usage tracking.
     *
     * @return void
     */
    protected function registerUsageObservers()
    {
        // User model observer
        if (class_exists(\Webkul\User\Models\User::class)) {
            \Webkul\User\Models\User::observe(
                new \Webkul\Tenant\Observers\TenantResourceObserver('users')
            );
        }

        // Contact (Person) model observer
        if (class_exists(\Webkul\Contact\Models\Person::class)) {
            \Webkul\Contact\Models\Person::observe(
                new \Webkul\Tenant\Observers\TenantResourceObserver('contacts')
            );
        }

        // Lead model observer
        if (class_exists(\Webkul\Lead\Models\Lead::class)) {
            \Webkul\Lead\Models\Lead::observe(
                new \Webkul\Tenant\Observers\TenantResourceObserver('leads')
            );
        }

        // Activity model observer
        if (class_exists(\Webkul\Activity\Models\Activity::class)) {
            \Webkul\Activity\Models\Activity::observe(
                new \Webkul\Tenant\Observers\TenantResourceObserver('activities')
            );
        }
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

        // Register UsageTracker as a singleton
        $this->app->singleton(\Webkul\Tenant\Services\UsageTracker::class);

        // Register TenantProvisioner as a singleton
        $this->app->singleton(\Webkul\Tenant\Services\TenantProvisioner::class);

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
