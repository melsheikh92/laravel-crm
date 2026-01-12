<?php

use Webkul\Tenant\Models\Tenant;

if (! function_exists('tenant')) {
    /**
     * Get the current tenant instance.
     *
     * @return \Webkul\Tenant\Models\Tenant|null
     */
    function tenant()
    {
        return app('tenant');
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
        if (is_int($tenant)) {
            $tenant = Tenant::find($tenant);
        }

        app()->instance('tenant', $tenant);

        if ($tenant && function_exists('session')) {
            session(['tenant_id' => $tenant->id]);
        }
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
        $tenant = tenant();

        return $tenant ? $tenant->id : null;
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
        return tenant() !== null;
    }
}
