<?php

namespace Webkul\Tenant\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Webkul\Tenant\Contracts\Tenant as TenantContract;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Services\TenantManager;

class IdentifyTenant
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
        // Skip tenant identification for exempt routes
        if ($this->isExemptRoute($request)) {
            return $next($request);
        }

        // Try to identify tenant from the request host
        $tenant = $this->identifyTenant($request);

        if ($tenant) {
            // Set the tenant context
            $this->tenantManager->setTenant($tenant);
        } else {
            // Check if this is the central domain (allowed to not have tenant)
            if (! $this->isCentralDomain($request)) {
                // If not central domain and no tenant found, this is an error
                // For now, we'll continue without tenant context
                // This allows the application to handle the error appropriately
            }
        }

        return $next($request);
    }

    /**
     * Identify tenant from the request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Webkul\Tenant\Contracts\Tenant|null
     */
    protected function identifyTenant(Request $request): ?TenantContract
    {
        $host = $request->getHost();

        if (! $host) {
            return null;
        }

        // Get the identification strategy from config
        $strategy = config('tenant.identification', 'domain_or_subdomain');

        $tenant = null;

        // Try to identify tenant based on strategy
        switch ($strategy) {
            case 'domain':
                $tenant = Tenant::findByDomain($host);
                break;

            case 'subdomain':
                $subdomain = $this->extractSubdomain($host);
                if ($subdomain) {
                    $tenant = Tenant::findBySubdomain($subdomain);
                }
                break;

            case 'domain_or_subdomain':
            default:
                $tenant = Tenant::matchDomain($host);
                break;
        }

        return $tenant;
    }

    /**
     * Extract subdomain from host.
     *
     * @param  string  $host
     * @return string|null
     */
    protected function extractSubdomain(string $host): ?string
    {
        $parts = explode('.', $host);

        if (count($parts) > 1) {
            return $parts[0];
        }

        return null;
    }

    /**
     * Check if the current route is exempt from tenant identification.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function isExemptRoute(Request $request): bool
    {
        $exemptRoutes = config('tenant.exempt_routes', []);

        $path = $request->path();

        foreach ($exemptRoutes as $pattern) {
            // Convert wildcard pattern to regex
            $pattern = preg_quote($pattern, '/');
            $pattern = str_replace('\\*', '.*', $pattern);

            if (preg_match('/^' . $pattern . '$/', $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the request is for the central domain.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function isCentralDomain(Request $request): bool
    {
        $centralDomain = config('tenant.central_domain', config('app.url'));

        // Parse the central domain to get the host
        $centralHost = parse_url($centralDomain, PHP_URL_HOST) ?? $centralDomain;

        $currentHost = $request->getHost();

        return $currentHost === $centralHost;
    }
}
