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

if (! function_exists('tenant_branding')) {
    /**
     * Get all branding settings for the current tenant.
     *
     * @return array
     */
    function tenant_branding(): array
    {
        return [
            'logo' => tenant_setting('branding.logo'),
            'favicon' => tenant_setting('branding.favicon'),
            'name' => tenant_setting('branding.name'),
            'tagline' => tenant_setting('branding.tagline'),
            'primary_color' => tenant_setting('branding.primary_color'),
            'secondary_color' => tenant_setting('branding.secondary_color'),
        ];
    }
}

if (! function_exists('tenant_logo')) {
    /**
     * Get the tenant logo URL.
     *
     * @param  string|null  $default
     * @return string|null
     */
    function tenant_logo(?string $default = null): ?string
    {
        $logo = tenant_setting('branding.logo');

        if ($logo) {
            return \Illuminate\Support\Facades\Storage::url($logo);
        }

        return $default;
    }
}

if (! function_exists('tenant_favicon')) {
    /**
     * Get the tenant favicon URL.
     *
     * @param  string|null  $default
     * @return string|null
     */
    function tenant_favicon(?string $default = null): ?string
    {
        $favicon = tenant_setting('branding.favicon');

        if ($favicon) {
            return \Illuminate\Support\Facades\Storage::url($favicon);
        }

        return $default;
    }
}

if (! function_exists('tenant_company_name')) {
    /**
     * Get the tenant company name.
     *
     * @param  string|null  $default
     * @return string|null
     */
    function tenant_company_name(?string $default = null): ?string
    {
        return tenant_setting('branding.name', $default);
    }
}

if (! function_exists('tenant_tagline')) {
    /**
     * Get the tenant tagline.
     *
     * @param  string|null  $default
     * @return string|null
     */
    function tenant_tagline(?string $default = null): ?string
    {
        return tenant_setting('branding.tagline', $default);
    }
}

if (! function_exists('tenant_primary_color')) {
    /**
     * Get the tenant primary color.
     *
     * @param  string  $default
     * @return string
     */
    function tenant_primary_color(string $default = '#4F46E5'): string
    {
        return tenant_setting('branding.primary_color', $default);
    }
}

if (! function_exists('tenant_secondary_color')) {
    /**
     * Get the tenant secondary color.
     *
     * @param  string  $default
     * @return string
     */
    function tenant_secondary_color(string $default = '#10B981'): string
    {
        return tenant_setting('branding.secondary_color', $default);
    }
}

if (! function_exists('usage_tracker')) {
    /**
     * Get the UsageTracker service instance.
     *
     * @return \Webkul\Tenant\Services\UsageTracker
     */
    function usage_tracker()
    {
        return app(\Webkul\Tenant\Services\UsageTracker::class);
    }
}

if (! function_exists('tenant_usage')) {
    /**
     * Get the usage statistics for the current tenant.
     *
     * @return array
     */
    function tenant_usage(): array
    {
        $tenantId = tenantId();

        if (!$tenantId) {
            return [
                'users' => 0,
                'contacts' => 0,
                'leads' => 0,
                'activities' => 0,
                'storage_mb' => 0,
            ];
        }

        return usage_tracker()->getStatistics($tenantId);
    }
}

if (! function_exists('track_usage')) {
    /**
     * Track resource usage for the current tenant.
     *
     * @param  string  $resource
     * @param  string  $action
     * @param  int  $amount
     * @return bool
     */
    function track_usage(string $resource, string $action, int $amount = 1): bool
    {
        $tenantId = tenantId();

        if (!$tenantId) {
            return false;
        }

        return usage_tracker()->track($tenantId, $resource, $action, $amount);
    }
}

if (! function_exists('increment_usage')) {
    /**
     * Increment resource usage for the current tenant.
     *
     * @param  string  $resource
     * @param  int  $amount
     * @return bool
     */
    function increment_usage(string $resource, int $amount = 1): bool
    {
        return track_usage($resource, 'increment', $amount);
    }
}

if (! function_exists('decrement_usage')) {
    /**
     * Decrement resource usage for the current tenant.
     *
     * @param  string  $resource
     * @param  int  $amount
     * @return bool
     */
    function decrement_usage(string $resource, int $amount = 1): bool
    {
        return track_usage($resource, 'decrement', $amount);
    }
}

if (! function_exists('has_exceeded_quota')) {
    /**
     * Check if current tenant has exceeded any quota limits.
     *
     * @param  array  $limits
     * @return bool
     */
    function has_exceeded_quota(array $limits): bool
    {
        $tenantId = tenantId();

        if (!$tenantId) {
            return false;
        }

        return usage_tracker()->hasExceededLimits($tenantId, $limits);
    }
}

if (! function_exists('get_usage_percentage')) {
    /**
     * Get usage percentage for a resource.
     *
     * @param  string  $resource
     * @param  int|null  $limit
     * @return float
     */
    function get_usage_percentage(string $resource, ?int $limit): float
    {
        $tenantId = tenantId();

        if (!$tenantId) {
            return 0;
        }

        return usage_tracker()->getUsagePercentage($tenantId, $resource, $limit);
    }
}

if (! function_exists('check_quota')) {
    /**
     * Check if a resource quota would be exceeded.
     *
     * @param  string  $resource
     * @return bool
     */
    function check_quota(string $resource): bool
    {
        $tenantId = tenantId();

        if (!$tenantId) {
            return false; // No quota check without tenant
        }

        $subscription = \Webkul\Tenant\Models\TenantSubscriptionProxy::where('tenant_id', $tenantId)
            ->active()
            ->first();

        if (!$subscription) {
            return false; // No subscription means no limits
        }

        $plan = $subscription->plan;
        $limit = $plan->getLimit($resource);

        if ($limit === null) {
            return false; // Unlimited
        }

        $usage = usage_tracker()->getUsage($tenantId);

        if (!$usage) {
            return false; // No usage recorded
        }

        $currentUsage = $usage->getResourceCount($resource);

        return $currentUsage >= $limit;
    }
}

if (! function_exists('get_quota_limit')) {
    /**
     * Get the quota limit for a resource.
     *
     * @param  string  $resource
     * @return int|null
     */
    function get_quota_limit(string $resource): ?int
    {
        $tenantId = tenantId();

        if (!$tenantId) {
            return null;
        }

        $subscription = \Webkul\Tenant\Models\TenantSubscriptionProxy::where('tenant_id', $tenantId)
            ->active()
            ->first();

        if (!$subscription) {
            return null;
        }

        return $subscription->plan->getLimit($resource);
    }
}

if (! function_exists('get_quota_usage')) {
    /**
     * Get the current usage for a resource.
     *
     * @param  string  $resource
     * @return int
     */
    function get_quota_usage(string $resource): int
    {
        $tenantId = tenantId();

        if (!$tenantId) {
            return 0;
        }

        $usage = usage_tracker()->getUsage($tenantId);

        if (!$usage) {
            return 0;
        }

        return $usage->getResourceCount($resource);
    }
}

if (! function_exists('can_create_resource')) {
    /**
     * Check if a resource can be created based on quota limits.
     *
     * @param  string  $resource
     * @param  int  $count
     * @return bool
     */
    function can_create_resource(string $resource, int $count = 1): bool
    {
        $limit = get_quota_limit($resource);

        if ($limit === null) {
            return true; // Unlimited
        }

        $currentUsage = get_quota_usage($resource);

        return ($currentUsage + $count) <= $limit;
    }
}
