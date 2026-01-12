<?php

namespace Webkul\Tenant\Traits;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Tenant\Database\Scopes\TenantScope;
use Webkul\Tenant\Models\TenantProxy;

trait BelongsToTenant
{
    /**
     * Boot the BelongsToTenant trait for a model.
     *
     * @return void
     */
    public static function bootBelongsToTenant()
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            if (! $model->isDirty('tenant_id')) {
                $model->tenant_id = $model->tenant_id ?? static::getCurrentTenantId();
            }
        });
    }

    /**
     * Get the tenant that owns the model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(TenantProxy::modelClass(), 'tenant_id');
    }

    /**
     * Get the name of the "tenant id" column.
     *
     * @return string
     */
    public function getTenantColumn()
    {
        return 'tenant_id';
    }

    /**
     * Get the fully qualified "tenant id" column.
     *
     * @return string
     */
    public function getQualifiedTenantColumn()
    {
        return $this->qualifyColumn($this->getTenantColumn());
    }

    /**
     * Get the current tenant ID.
     *
     * @return int|null
     */
    protected static function getCurrentTenantId()
    {
        // Check if tenant() helper is available
        if (function_exists('tenant')) {
            $tenant = tenant();

            return $tenant ? $tenant->id : null;
        }

        // Fallback to session if available
        if (function_exists('session') && session()->has('tenant_id')) {
            return session('tenant_id');
        }

        return null;
    }

    /**
     * Determine if the model is scoped to a specific tenant.
     *
     * @return bool
     */
    public function isTenantScoped()
    {
        return $this->tenant_id !== null;
    }

    /**
     * Determine if the model belongs to the current tenant.
     *
     * @return bool
     */
    public function belongsToCurrentTenant()
    {
        return $this->tenant_id === static::getCurrentTenantId();
    }
}
