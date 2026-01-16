<?php

use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Services\TenantManager;

if (! function_exists('tenant')) {
    /**
     * Get the current tenant instance.
     *
     * @return \Webkul\Tenant\Models\Tenant|null
     */
    function tenant()
    {
        return app(TenantManager::class)->getTenant();
    }
}

if (! function_exists('setTenant')) {
    /**
     * Set the current tenant.
     *
     * @param  \Webkul\Tenant\Models\Tenant|int|null  $tenant
     * @return void
     */
    function setTenant($tenant)
    {
        app(TenantManager::class)->setTenant($tenant);
    }
}

if (! function_exists('tenantId')) {
    /**
     * Get the current tenant ID.
     *
     * @return int|null
     */
    function tenantId()
    {
        return app(TenantManager::class)->getTenantId();
    }
}

if (! function_exists('hasTenant')) {
    /**
     * Check if a tenant is currently set.
     *
     * @return bool
     */
    function hasTenant()
    {
        return app(TenantManager::class)->hasTenant();
    }
}

if (! function_exists('forgetTenant')) {
    /**
     * Forget the current tenant.
     *
     * @return void
     */
    function forgetTenant()
    {
        app(TenantManager::class)->forgetTenant();
    }
}

if (! function_exists('asTenant')) {
    /**
     * Execute callback as a specific tenant.
     *
     * @param  \Webkul\Tenant\Models\Tenant|int|null  $tenant
     * @param  callable  $callback
     * @return mixed
     */
    function asTenant($tenant, callable $callback)
    {
        return app(TenantManager::class)->asTenant($tenant, $callback);
    }
}
