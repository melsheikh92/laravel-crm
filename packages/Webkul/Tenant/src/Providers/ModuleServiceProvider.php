<?php

namespace Webkul\Tenant\Providers;

use Webkul\Core\Providers\BaseModuleServiceProvider;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        \Webkul\Tenant\Models\Tenant::class,
    ];

    /**
     * Register service providers.
     *
     * @return void
     */
    public function register()
    {
        // Register BillingServiceProvider for billing functionality
        $this->app->register(BillingServiceProvider::class);
    }
}
