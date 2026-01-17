<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tenant Identification Strategy
    |--------------------------------------------------------------------------
    |
    | This option controls how tenants are identified from incoming requests.
    | Available strategies: 'domain', 'subdomain', 'domain_or_subdomain'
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
    | The central domain is the main application domain that doesn't require
    | a tenant context. This is typically where the super admin panel,
    | tenant registration, and installer are accessible.
    |
    */

    'central_domain' => env('TENANT_CENTRAL_DOMAIN', env('APP_URL')),

    /*
    |--------------------------------------------------------------------------
    | Exempt Routes
    |--------------------------------------------------------------------------
    |
    | Routes that are exempt from tenant identification. These routes will
    | work without a tenant context. Wildcards (*) are supported.
    |
    | Examples: 'installer/*', 'admin/*', 'tenant/register'
    |
    */

    'exempt_routes' => [
        'installer*',
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Strategy
    |--------------------------------------------------------------------------
    |
    | The database strategy for multi-tenancy.
    | - single: All tenants share the same database (separated by tenant_id)
    | - multi: Each tenant has a separate database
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
    | The fully qualified class name of the Tenant model. You may change
    | this to your own model if you want to extend the functionality.
    |
    */

    'model' => \Webkul\Tenant\Models\Tenant::class,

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
        'registration' => env('TENANT_REGISTRATION_ENABLED', false),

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

        /*
         * Reserved subdomains that cannot be used during registration.
         */
        'reserved_subdomains' => [
            'www', 'mail', 'ftp', 'localhost', 'admin', 'api', 'app', 'blog',
            'dev', 'staging', 'test', 'demo', 'email', 'smtp', 'pop', 'imap',
            'ns1', 'ns2', 'dns', 'cdn', 'static', 'assets', 'media', 'help',
            'support', 'docs', 'documentation', 'billing', 'payment', 'pay',
            'secure', 'ssl', 'vpn', 'proxy', 'gateway', 'webmail', 'calendar',
            'crm', 'erp', 'portal', 'dashboard', 'console', 'panel', 'cp',
        ],

        /*
         * Default roles to create when provisioning a new tenant.
         */
        'default_roles' => [
            [
                'name'            => 'Administrator',
                'description'     => 'Full access to all features',
                'permission_type' => 'all',
            ],
            [
                'name'            => 'Manager',
                'description'     => 'Can manage leads, contacts, and activities',
                'permission_type' => 'custom',
            ],
            [
                'name'            => 'Sales',
                'description'     => 'Can view and manage own leads and contacts',
                'permission_type' => 'custom',
            ],
        ],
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
    | Quota Enforcement
    |--------------------------------------------------------------------------
    |
    | Configure how quota limits are enforced for tenant resources.
    |
    */

    'quota_enforcement' => [
        /*
         * Enable quota enforcement checks.
         * When disabled, tenants can exceed their plan limits.
         */
        'enabled' => env('TENANT_QUOTA_ENFORCEMENT_ENABLED', true),

        /*
         * Routes that are exempt from quota checking.
         * Wildcards (*) are supported.
         */
        'exempt_routes' => [
            'admin/tenants/*',  // Super admin routes
            'super-admin/*',
        ],

        /*
         * Allow operations that would exceed quota but with warnings.
         * When false, operations are blocked before exceeding limits.
         */
        'soft_mode' => env('TENANT_QUOTA_SOFT_MODE', false),

        /*
         * Show upgrade prompts when quota is exceeded.
         */
        'show_upgrade_prompt' => true,

        /*
         * Grace period percentage (e.g., 10 means allow 10% over limit).
         * Set to 0 for strict enforcement.
         */
        'grace_period_percent' => 0,
    ],

    /*
    |--------------------------------------------------------------------------
    | Usage Tracking Configuration
    |--------------------------------------------------------------------------
    |
    | Configure how resource usage is tracked for tenants.
    |
    */

    'usage_tracking' => [
        /*
         * Enable automatic usage tracking.
         */
        'enabled' => env('TENANT_USAGE_TRACKING_ENABLED', true),

        /*
         * Resources to track automatically.
         */
        'track_resources' => [
            'users',
            'contacts',
            'leads',
            'activities',
        ],

        /*
         * Automatically recalculate usage from actual data periodically.
         */
        'auto_recalculate' => env('TENANT_USAGE_AUTO_RECALCULATE', false),

        /*
         * Recalculation interval in hours.
         */
        'recalculate_interval' => 24,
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

    /*
    |--------------------------------------------------------------------------
    | User Invitation Configuration
    |--------------------------------------------------------------------------
    |
    | Settings related to inviting users to join a tenant.
    |
    */

    'invitation' => [
        /*
         * Number of days before an invitation expires.
         */
        'expiration_days' => env('TENANT_INVITATION_EXPIRATION_DAYS', 7),

        /*
         * Maximum number of pending invitations per tenant.
         * Set to null for unlimited.
         */
        'max_pending' => env('TENANT_MAX_PENDING_INVITATIONS', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | Data Retention Policy
    |--------------------------------------------------------------------------
    |
    | Configure how long deleted tenant data is retained before permanent
    | deletion. This is important for compliance and recovery purposes.
    |
    */

    'retention' => [
        /*
         * Number of days to retain soft-deleted tenants before permanent deletion.
         * Set to null to disable automatic permanent deletion.
         */
        'soft_delete_days' => env('TENANT_SOFT_DELETE_RETENTION_DAYS', 30),

        /*
         * Number of days to retain suspended tenant data.
         * After this period, suspended tenants may be automatically deleted.
         * Set to null to disable automatic deletion of suspended tenants.
         */
        'suspended_days' => env('TENANT_SUSPENDED_RETENTION_DAYS', 90),

        /*
         * Enable automatic cleanup of expired tenants.
         * This should be run via a scheduled task.
         */
        'auto_cleanup' => env('TENANT_AUTO_CLEANUP_ENABLED', false),

        /*
         * Notification preferences for tenant lifecycle events.
         */
        'notifications' => [
            /*
             * Send email when tenant is suspended.
             */
            'suspension' => env('TENANT_NOTIFY_SUSPENSION', true),

            /*
             * Send email when tenant is reactivated.
             */
            'reactivation' => env('TENANT_NOTIFY_REACTIVATION', true),

            /*
             * Send email when tenant is deleted (deprovisioned).
             */
            'deletion' => env('TENANT_NOTIFY_DELETION', true),

            /*
             * Send warning email before scheduled data deletion.
             */
            'deletion_warning' => env('TENANT_NOTIFY_DELETION_WARNING', true),

            /*
             * Number of days before deletion to send warning.
             */
            'warning_days_before' => env('TENANT_DELETION_WARNING_DAYS', 7),
        ],
    ],
];
