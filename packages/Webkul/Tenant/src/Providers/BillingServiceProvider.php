<?php

namespace Webkul\Tenant\Providers;

use Illuminate\Support\ServiceProvider;

class BillingServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        // Load billing routes
        $this->loadRoutesFrom(__DIR__.'/../Routes/billing.php');

        // Publish billing configuration
        $this->publishes([
            dirname(__DIR__).'/Config/billing.php' => config_path('billing.php'),
        ], 'billing-config');

        // Load billing language files
        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'billing');

        // Load billing views
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'billing');

        // Register console commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Webkul\Tenant\Console\Commands\ProcessSubscriptionsCommand::class,
            ]);
        }
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        // Merge billing configuration
        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/billing.php',
            'billing'
        );

        // Register billing service (to be implemented in subtask 7.3)
        $this->app->singleton(\Webkul\Tenant\Services\BillingService::class);

        // Register payment gateway manager
        $this->app->singleton(\Webkul\Tenant\Services\PaymentGatewayManager::class);

        // Register invoice service (to be implemented in subtask 7.2)
        $this->app->singleton(\Webkul\Tenant\Services\InvoiceService::class);

        // Register subscription lifecycle service
        $this->app->singleton(\Webkul\Tenant\Services\SubscriptionLifecycleService::class);
    }
}
