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
    'central_domain' => env('CENTRAL_DOMAIN', 'localhost'),

    /*
    |--------------------------------------------------------------------------
    | Database Strategy
    |--------------------------------------------------------------------------
    |
    | Determines the database isolation strategy for tenants.
    | Options: 'single' (single database with tenant_id), 'multi' (separate databases per tenant)
    |
    */
    'database' => env('TENANT_DATABASE_STRATEGY', 'single'),

    /*
    |--------------------------------------------------------------------------
    | Tenant Model
    |--------------------------------------------------------------------------
    |
    | The fully qualified class name of the Tenant model.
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
    |
    */
    'exempt_routes' => [
        'installer/*',
        'super-admin/*',
        'tenant/register',
    ],
];
