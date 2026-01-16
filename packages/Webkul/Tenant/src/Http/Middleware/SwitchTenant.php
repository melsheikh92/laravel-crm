<?php

namespace Webkul\Tenant\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Webkul\Activity\Models\Activity;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Services\TenantManager;

class SwitchTenant
{
    /**
     * The tenant manager instance.
     *
     * @var \Webkul\Tenant\Services\TenantManager
     */
    protected TenantManager $tenantManager;

    /**
     * Create a new middleware instance.
     *
     * @param  \Webkul\Tenant\Services\TenantManager  $tenantManager
     * @return void
     */
    public function __construct(TenantManager $tenantManager)
    {
        $this->tenantManager = $tenantManager;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Only process tenant switching for authenticated users
        if (! auth()->check()) {
            return $next($request);
        }

        // Only allow super admin users (users without tenant_id) to switch tenants
        if (! $this->isSuperAdmin()) {
            return $next($request);
        }

        // Check if tenant is being switched via request parameter
        if ($request->has('switch_tenant')) {
            $this->switchTenant($request, $request->input('switch_tenant'));
        }

        // Restore tenant from session if no tenant is currently set
        if (! $this->tenantManager->hasTenant() && session()->has('switched_tenant_id')) {
            $tenantId = session('switched_tenant_id');
            $tenant = Tenant::find($tenantId);

            if ($tenant) {
                $this->tenantManager->setTenant($tenant);
            }
        }

        return $next($request);
    }

    /**
     * Check if the current user is a super admin.
     *
     * @return bool
     */
    protected function isSuperAdmin(): bool
    {
        $user = auth()->user();

        // Super admin users have no tenant_id (they belong to the system, not a specific tenant)
        return $user && $user->tenant_id === null;
    }

    /**
     * Switch to the specified tenant.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int|string|null  $tenantId
     * @return void
     */
    protected function switchTenant(Request $request, $tenantId): void
    {
        // Handle tenant switching
        if ($tenantId === null || $tenantId === '' || $tenantId === '0') {
            // Clear tenant context
            $this->clearTenant();
        } else {
            // Set the specified tenant
            $tenant = Tenant::find($tenantId);

            if ($tenant) {
                $previousTenantId = $this->tenantManager->getTenantId();

                $this->tenantManager->setTenant($tenant);

                // Store in session for persistence
                session(['switched_tenant_id' => $tenant->id]);

                // Log the tenant switch
                $this->logTenantSwitch($request, $tenant, $previousTenantId);
            }
        }
    }

    /**
     * Clear the current tenant context.
     *
     * @return void
     */
    protected function clearTenant(): void
    {
        $previousTenantId = $this->tenantManager->getTenantId();

        $this->tenantManager->forgetTenant();

        // Clear from session
        session()->forget('switched_tenant_id');

        // Log the tenant clear
        if ($previousTenantId) {
            $this->logTenantClear(auth()->user(), $previousTenantId);
        }
    }

    /**
     * Log the tenant switch to activity log.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  int|null  $previousTenantId
     * @return void
     */
    protected function logTenantSwitch(Request $request, Tenant $tenant, ?int $previousTenantId): void
    {
        try {
            $user = auth()->user();

            if (! $user) {
                return;
            }

            $title = trans('tenant::app.activities.switched_tenant', [
                'user' => $user->name,
                'tenant' => $tenant->name,
            ]);

            Activity::create([
                'type' => 'tenant_switch',
                'title' => $title,
                'description' => $title,
                'user_id' => $user->id,
                'tenant_id' => null, // Super admin activities are not tenant-specific
                'is_done' => 1,
            ]);
        } catch (\Exception $e) {
            // Silently fail if activity logging fails
            // This prevents tenant switching from failing due to logging issues
        }
    }

    /**
     * Log the tenant clear to activity log.
     *
     * @param  \Webkul\User\Models\User  $user
     * @param  int  $previousTenantId
     * @return void
     */
    protected function logTenantClear($user, int $previousTenantId): void
    {
        try {
            $previousTenant = Tenant::find($previousTenantId);

            if (! $previousTenant) {
                return;
            }

            $title = trans('tenant::app.activities.cleared_tenant', [
                'user' => $user->name,
                'tenant' => $previousTenant->name,
            ]);

            Activity::create([
                'type' => 'tenant_clear',
                'title' => $title,
                'description' => $title,
                'user_id' => $user->id,
                'tenant_id' => null, // Super admin activities are not tenant-specific
                'is_done' => 1,
            ]);
        } catch (\Exception $e) {
            // Silently fail if activity logging fails
        }
    }
}
