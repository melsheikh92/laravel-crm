<?php

namespace Webkul\Tenant\Database\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $builder
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function apply(Builder $builder, Model $model)
    {
        $tenantId = $this->getCurrentTenantId();

        if ($tenantId !== null) {
            $builder->where($model->getQualifiedTenantColumn(), $tenantId);
        }
    }

    /**
     * Extend the query builder with the needed functions.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $builder
     * @return void
     */
    public function extend(Builder $builder)
    {
        $this->addWithoutTenantScope($builder);
        $this->addWithTenant($builder);
        $this->addAllTenants($builder);
    }

    /**
     * Add the withoutTenantScope extension to the builder.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $builder
     * @return void
     */
    protected function addWithoutTenantScope(Builder $builder)
    {
        $builder->macro('withoutTenantScope', function (Builder $builder) {
            return $builder->withoutGlobalScope($this);
        });
    }

    /**
     * Add the withTenant extension to the builder.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $builder
     * @return void
     */
    protected function addWithTenant(Builder $builder)
    {
        $builder->macro('withTenant', function (Builder $builder, $tenantId) {
            return $builder->withoutGlobalScope($this)
                ->where($builder->getModel()->getQualifiedTenantColumn(), $tenantId);
        });
    }

    /**
     * Add the allTenants extension to the builder.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $builder
     * @return void
     */
    protected function addAllTenants(Builder $builder)
    {
        $builder->macro('allTenants', function (Builder $builder) {
            return $builder->withoutGlobalScope($this);
        });
    }

    /**
     * Get the current tenant ID.
     *
     * @return int|null
     */
    protected function getCurrentTenantId()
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
}
