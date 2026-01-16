<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tenant Identification Strategy
    |--------------------------------------------------------------------------
    |
    | Determines how tenants are identified from incoming requests.
    | Options: 'domain', 'subdomain', 'domain_or_subdomain'
    |
    | - domain: Identifies tenant by matching the full domain
    | - subdomain: Identifies tenant by matching the subdomain part
    | - domain_or_subdomain: Tries both domain and subdomain matching
    |
    */
    'identification' => env('TENANT_IDENTIFICATION', 'domain_or_subdomain'),

    /*
    |--------------------------------------------------------------------------
    | Central Domain
    |--------------------------------------------------------------------------
    |
    | The central/main domain for the application where the super admin
    | dashboard and tenant registration are accessible.
    |
    */
    'central_domain' => env('TENANT_CENTRAL_DOMAIN', env('APP_URL')),

    /*
    |--------------------------------------------------------------------------
    | Database Strategy
    |--------------------------------------------------------------------------
    |
    | Determines the database isolation strategy for tenants.
    | Options: 'single' (single database with tenant_id), 'multi' (separate databases per tenant)
    |
    | Note: multi-database strategy is not yet implemented.
    |
    */
    'database_strategy' => env('TENANT_DATABASE_STRATEGY', 'single'),

    /*
    |--------------------------------------------------------------------------
    | Tenant Model
    |--------------------------------------------------------------------------
    |
    | The fully qualified class name of the Tenant model.
    | You may change this to your own model if you want to extend functionality.
    |
    */
    'model' => \Webkul\Tenant\Models\Tenant::class,

    /*
    |--------------------------------------------------------------------------
    | Exempt Routes
    |--------------------------------------------------------------------------
    |
    | Routes that should be exempt from tenant identification middleware.
    | These routes will be accessible without tenant context.
    | Wildcards (*) are supported.
    |
    */
    'exempt_routes' => [
        'installer*',
    ],

    /*
    |--------------------------------------------------------------------------
    | Session Configuration
    |--------------------------------------------------------------------------
    |
    | Configure how tenant information is stored in the session.
    |
    */
    'session' => [
        /*
         * The session key used to store the current tenant ID.
         */
        'key' => 'tenant_id',

        /*
         * The session key used to store the original tenant ID when super admin
         * switches to a different tenant.
         */
        'original_key' => 'original_tenant_id',
    ],

    /*
    |--------------------------------------------------------------------------
    | Middleware Configuration
    |--------------------------------------------------------------------------
    |
    | Configure middleware behavior for tenant identification and switching.
    |
    */
    'middleware' => [
        /*
         * Enable/disable automatic tenant identification from domain/subdomain.
         */
        'identify' => env('TENANT_IDENTIFICATION_ENABLED', true),

        /*
         * Enable/disable super admin tenant switching functionality.
         */
        'enable_switching' => env('TENANT_SWITCHING_ENABLED', true),

        /*
         * The request parameter name used for tenant switching.
         * Example: ?switch_tenant=1 or ?switch_tenant=0 (to clear)
         */
        'switch_parameter' => 'switch_tenant',
    ],

    /*
    |--------------------------------------------------------------------------
    | Fallback Behavior
    |--------------------------------------------------------------------------
    |
    | Configure behavior when tenant identification fails or tenant is not found.
    |
    */
    'fallback' => [
        /*
         * Redirect to this route when tenant is not found.
         * Set to null to show 404 error instead.
         */
        'not_found_route' => null,

        /*
         * Redirect to this route when accessing tenant routes without tenant context.
         * Set to null to allow access without tenant context.
         */
        'no_context_route' => null,

        /*
         * Show detailed error messages in debug mode.
         */
        'debug_mode' => env('APP_DEBUG', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Tenant Settings
    |--------------------------------------------------------------------------
    |
    | Default settings applied when a new tenant is provisioned.
    | These can be overridden during tenant creation.
    |
    */
    'defaults' => [
        /*
         * Default tenant status when created.
         */
        'is_active' => true,

        /*
         * Default branding settings for new tenants.
         */
        'branding' => [
            'logo' => null,
            'favicon' => null,
            'name' => null,
            'tagline' => null,
            'primary_color' => '#4F46E5',
            'secondary_color' => '#10B981',
        ],

        /*
         * Default locale for new tenants.
         */
        'locale' => 'en',

        /*
         * Default timezone for new tenants.
         */
        'timezone' => 'UTC',

        /*
         * Default currency for new tenants.
         */
        'currency' => 'USD',
    ],

    /*
    |--------------------------------------------------------------------------
    | Provisioning Configuration
    |--------------------------------------------------------------------------
    |
    | Settings related to automatic tenant provisioning.
    |
    */
    'provisioning' => [
        /*
         * Enable public tenant registration.
         */
        'enable_registration' => env('TENANT_REGISTRATION_ENABLED', false),

        /*
         * Require email verification for new tenant admins.
         */
        'require_verification' => env('TENANT_VERIFICATION_REQUIRED', true),

        /*
         * Default subscription plan for new tenants (if applicable).
         */
        'default_plan' => env('TENANT_DEFAULT_PLAN', null),

        /*
         * Auto-create default roles and permissions for new tenants.
         */
        'create_defaults' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Resource Quotas
    |--------------------------------------------------------------------------
    |
    | Default resource limits for new tenants.
    | These can be overridden by subscription plans.
    |
    */
    'quotas' => [
        /*
         * Maximum number of users allowed per tenant.
         * Set to null for unlimited.
         */
        'max_users' => null,

        /*
         * Maximum number of contacts allowed per tenant.
         * Set to null for unlimited.
         */
        'max_contacts' => null,

        /*
         * Maximum number of leads allowed per tenant.
         * Set to null for unlimited.
         */
        'max_leads' => null,

        /*
         * Maximum storage in MB per tenant.
         * Set to null for unlimited.
         */
        'max_storage_mb' => null,

        /*
         * Enforce quotas strictly or allow soft limits.
         */
        'strict_mode' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Usage Tracking Configuration
    |--------------------------------------------------------------------------
    |
    | Configure automatic resource usage tracking for tenants.
    |
    */
    'usage_tracking' => [
        /*
         * Enable automatic usage tracking.
         * When enabled, resource counts are automatically updated on model events.
         */
        'enabled' => env('TENANT_USAGE_TRACKING_ENABLED', true),

        /*
         * Track the following resources:
         * - users: Track user count
         * - contacts: Track contact (person) count
         * - leads: Track lead count
         * - activities: Track activity count
         */
        'track_resources' => [
            'users',
            'contacts',
            'leads',
            'activities',
        ],

        /*
         * Automatically recalculate usage periodically.
         * This helps fix any discrepancies from automatic tracking.
         */
        'auto_recalculate' => env('TENANT_USAGE_AUTO_RECALCULATE', false),

        /*
         * Interval for auto-recalculation in hours.
         */
        'recalculate_interval' => env('TENANT_USAGE_RECALCULATE_INTERVAL', 24),
    ],

    /*
    |--------------------------------------------------------------------------
    | Caching Configuration
    |--------------------------------------------------------------------------
    |
    | Configure caching behavior for tenant settings and lookups.
    |
    */
    'cache' => [
        /*
         * Enable caching of tenant settings.
         */
        'enabled' => env('TENANT_CACHE_ENABLED', true),

        /*
         * Cache TTL in minutes.
         */
        'ttl' => env('TENANT_CACHE_TTL', 60),

        /*
         * Cache key prefix.
         */
        'prefix' => 'tenant:',
    ],
];
