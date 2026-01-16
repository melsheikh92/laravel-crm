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
    // work without a tenant context. Wildcards (*) are supported.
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
];
