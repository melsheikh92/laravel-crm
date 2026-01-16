<?php

namespace Webkul\Tenant\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Webkul\Tenant\Exceptions\QuotaExceeded;
use Webkul\Tenant\Models\TenantSubscriptionProxy;

class CheckQuotas
{
    /**
     * The resources to check for the current request.
     *
     * @var array
     */
    protected $resourcesToCheck = [];

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  ...$resources
     * @return mixed
     */
    public function handle(Request $request, Closure $next, ...$resources)
    {
        // Skip quota checking if not enabled in config
        if (! config('tenant.quota_enforcement.enabled', true)) {
            return $next($request);
        }

        // Skip if no tenant context
        if (! tenant()) {
            return $next($request);
        }

        // Skip for super admin
        if (auth()->guard('user')->check() && auth()->guard('user')->user()->tenant_id === null) {
            return $next($request);
        }

        // Determine which resources to check based on middleware parameters or request
        $this->resourcesToCheck = $this->determineResourcesToCheck($request, $resources);

        // Check quotas if resources specified
        if (! empty($this->resourcesToCheck)) {
            $this->verifyQuotas();
        }

        return $next($request);
    }

    /**
     * Determine which resources to check based on request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  array  $middlewareResources
     * @return array
     */
    protected function determineResourcesToCheck(Request $request, array $middlewareResources): array
    {
        // If resources explicitly specified in middleware, use those
        if (! empty($middlewareResources)) {
            return $middlewareResources;
        }

        // Auto-detect resources based on request route and method
        return $this->autoDetectResources($request);
    }

    /**
     * Auto-detect resources based on request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    protected function autoDetectResources(Request $request): array
    {
        $resources = [];

        // Only check for POST/create/store requests
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {
            return $resources;
        }

        $route = $request->route();
        if (! $route) {
            return $resources;
        }

        // Map routes to resources
        $routeMap = [
            'admin.users.store'      => ['users'],
            'admin.contacts.store'   => ['contacts'],
            'admin.leads.store'      => ['leads'],
            'admin.activities.store' => ['activities'],
        ];

        $routeName = $route->getName();
        if (isset($routeMap[$routeName])) {
            $resources = $routeMap[$routeName];
        }

        // Check for file uploads for storage quota
        if ($request->hasFile('file') || $request->hasFile('attachment') || $request->hasFile('image')) {
            $resources[] = 'storage';
        }

        return array_unique($resources);
    }

    /**
     * Verify that all quotas are within limits.
     *
     * @return void
     *
     * @throws \Webkul\Tenant\Exceptions\QuotaExceeded
     */
    protected function verifyQuotas(): void
    {
        $tenant = tenant();
        $subscription = $this->getActiveSubscription($tenant->id);

        if (! $subscription) {
            // No subscription means no limits (or could throw error)
            return;
        }

        $plan = $subscription->plan;
        $limits = $this->getPlanLimits($plan);
        $usage = usage_tracker()->getUsage($tenant->id);

        if (! $usage) {
            return; // No usage recorded yet
        }

        foreach ($this->resourcesToCheck as $resource) {
            if (! isset($limits[$resource])) {
                continue; // No limit defined for this resource
            }

            $maxLimit = $limits[$resource];

            if ($maxLimit === null) {
                continue; // Unlimited
            }

            $currentUsage = $usage->getResourceCount($resource);

            // Check if creating one more would exceed the limit
            if ($currentUsage >= $maxLimit) {
                throw new QuotaExceeded($resource, $currentUsage, $maxLimit);
            }
        }
    }

    /**
     * Get the active subscription for a tenant.
     *
     * @param  int  $tenantId
     * @return \Webkul\Tenant\Models\TenantSubscription|null
     */
    protected function getActiveSubscription(int $tenantId)
    {
        return TenantSubscriptionProxy::where('tenant_id', $tenantId)
            ->active()
            ->first();
    }

    /**
     * Get the limits from a subscription plan.
     *
     * @param  \Webkul\Tenant\Models\SubscriptionPlan  $plan
     * @return array
     */
    protected function getPlanLimits($plan): array
    {
        return [
            'users'     => $plan->getLimit('users'),
            'contacts'  => $plan->getLimit('contacts'),
            'leads'     => $plan->getLimit('leads'),
            'storage'   => $plan->getLimit('storage_mb'),
        ];
    }
}
