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

if (! function_exists('tenant_settings')) {
    /**
     * Get the TenantSettings service instance.
     *
     * @return \Webkul\Tenant\Services\TenantSettings
     */
    function tenant_settings()
    {
        return app(\Webkul\Tenant\Services\TenantSettings::class);
    }
}

if (! function_exists('tenant_setting')) {
    /**
     * Get a tenant setting value.
     *
     * @param  string  $key
     * @param  mixed  $default
     * @return mixed
     */
    function tenant_setting(string $key, $default = null)
    {
        return tenant_settings()->get($key, $default);
    }
}

if (! function_exists('set_tenant_setting')) {
    /**
     * Set a tenant setting value.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @param  string  $type
     * @return bool
     */
    function set_tenant_setting(string $key, $value, string $type = 'string'): bool
    {
        return tenant_settings()->set($key, $value, $type);
    }
}

if (! function_exists('has_tenant_setting')) {
    /**
     * Check if a tenant setting exists.
     *
     * @param  string  $key
     * @return bool
     */
    function has_tenant_setting(string $key): bool
    {
        return tenant_settings()->has($key);
    }
}

if (! function_exists('forget_tenant_setting')) {
    /**
     * Forget a tenant setting.
     *
     * @param  string  $key
     * @return bool
     */
    function forget_tenant_setting(string $key): bool
    {
        return tenant_settings()->forget($key);
    }
}
