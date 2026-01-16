<?php

namespace Webkul\Tenant\Services;

use Webkul\Tenant\Contracts\Tenant as TenantContract;
use Webkul\Tenant\Models\Tenant;

class TenantManager
{
    /**
     * The current tenant instance.
     *
     * @var \Webkul\Tenant\Contracts\Tenant|null
     */
    protected ?TenantContract $tenant = null;

    /**
     * The original tenant before any temporary switching.
     *
     * @var \Webkul\Tenant\Contracts\Tenant|null
     */
    protected ?TenantContract $originalTenant = null;

    /**
     * Get the current tenant instance.
     *
     * @return \Webkul\Tenant\Contracts\Tenant|null
     */
    public function getTenant(): ?TenantContract
    {
        return $this->tenant;
    }

    /**
     * Set the current tenant.
     *
     * @param  \Webkul\Tenant\Contracts\Tenant|int|null  $tenant
     * @return \Webkul\Tenant\Contracts\Tenant|null
     */
    public function setTenant($tenant): ?TenantContract
    {
        // Store the original tenant if this is the first time setting
        if ($this->originalTenant === null && $this->tenant !== null) {
            $this->originalTenant = $this->tenant;
        }

        // Resolve tenant from ID if needed
        if (is_int($tenant)) {
            $tenant = Tenant::find($tenant);
        }

        $this->tenant = $tenant;

        // Store in session for persistence across requests
        if ($tenant && function_exists('session')) {
            session(['tenant_id' => $tenant->id]);
        } elseif ($tenant === null && function_exists('session')) {
            session()->forget('tenant_id');
        }

        // Update the app instance
        app()->instance('tenant', $tenant);

        return $tenant;
    }

    /**
     * Get the current tenant ID.
     *
     * @return int|null
     */
    public function getTenantId(): ?int
    {
        return $this->tenant ? $this->tenant->id : null;
    }

    /**
     * Check if a tenant is currently set.
     *
     * @return bool
     */
    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    /**
     * Forget the current tenant.
     *
     * @return void
     */
    public function forgetTenant(): void
    {
        $this->tenant = null;

        if (function_exists('session')) {
            session()->forget('tenant_id');
        }

        app()->instance('tenant', null);
    }

    /**
     * Temporarily switch to a different tenant for a callback.
     *
     * @param  \Webkul\Tenant\Contracts\Tenant|int|null  $tenant
     * @param  callable  $callback
     * @return mixed
     */
    public function asTenant($tenant, callable $callback)
    {
        $previousTenant = $this->getTenant();

        $this->setTenant($tenant);

        try {
            return $callback();
        } finally {
            $this->setTenant($previousTenant);
        }
    }

    /**
     * Get the original tenant before any temporary switching.
     *
     * @return \Webkul\Tenant\Contracts\Tenant|null
     */
    public function getOriginalTenant(): ?TenantContract
    {
        return $this->originalTenant;
    }

    /**
     * Restore the original tenant.
     *
     * @return \Webkul\Tenant\Contracts\Tenant|null
     */
    public function restoreOriginalTenant(): ?TenantContract
    {
        $original = $this->originalTenant;
        $this->originalTenant = null;

        return $this->setTenant($original);
    }

    /**
     * Initialize tenant from session.
     *
     * @return void
     */
    public function initializeFromSession(): void
    {
        if ($this->tenant === null && function_exists('session') && session()->has('tenant_id')) {
            $tenantId = session('tenant_id');
            $tenant = Tenant::find($tenantId);

            if ($tenant) {
                $this->setTenant($tenant);
            }
        }
    }

    /**
     * Check if the current tenant is active.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->tenant && $this->tenant->isActive();
    }

    /**
     * Get a setting from the current tenant.
     *
     * @param  string  $key
     * @param  mixed  $default
     * @return mixed
     */
    public function getSetting(string $key, $default = null)
    {
        return $this->tenant ? $this->tenant->getSetting($key, $default) : $default;
    }

    /**
     * Set a setting on the current tenant.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return bool
     */
    public function setSetting(string $key, $value): bool
    {
        return $this->tenant ? $this->tenant->setSetting($key, $value) : false;
    }

    /**
     * Get the tenant's URL.
     *
     * @return string
     */
    public function getUrl(): string
    {
        return $this->tenant ? $this->tenant->getUrl() : config('app.url');
    }
}
