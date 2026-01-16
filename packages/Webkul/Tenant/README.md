# Tenant Package

This package provides multi-tenancy support for Laravel CRM, enabling a single installation to serve multiple organizations with isolated data, branding, and configuration.

## Features

- Complete data isolation between tenants
- Per-tenant branding and domain configuration
- Tenant-specific user management
- Resource quotas and usage tracking
- Centralized billing integration
- Tenant provisioning automation

## Installation

This package is automatically loaded as part of the Laravel CRM installation.

## Configuration

The tenant configuration is published to `config/tenant.php`. This file contains all the settings needed to customize multi-tenancy behavior.

### Configuration Options

#### Identification Strategy

Determines how tenants are identified from incoming requests:

```php
'identification' => env('TENANT_IDENTIFICATION', 'domain_or_subdomain'),
```

- `domain`: Identifies tenant by matching the full domain (e.g., `tenant1.example.com`)
- `subdomain`: Identifies tenant by matching the subdomain part only (e.g., `tenant1.example.com` → `tenant1`)
- `domain_or_subdomain`: Tries both domain and subdomain matching (default)

#### Central Domain

The main application domain that doesn't require a tenant context:

```php
'central_domain' => env('TENANT_CENTRAL_DOMAIN', env('APP_URL')),
```

This is where the super admin panel, tenant registration, and installer are accessible.

#### Exempt Routes

Routes that work without a tenant context:

```php
'exempt_routes' => [
    'installer*',
],
```

Wildcards (`*`) are supported. Add routes like `'admin/*'` or `'tenant/register'` as needed.

#### Database Strategy

The database isolation strategy for tenants:

```php
'database_strategy' => env('TENANT_DATABASE_STRATEGY', 'single'),
```

- `single`: All tenants share the same database, separated by `tenant_id` (current implementation)
- `multi`: Each tenant has a separate database (future implementation)

#### Session Configuration

Configure how tenant information is stored in sessions:

```php
'session' => [
    'key' => 'tenant_id',           // Session key for current tenant ID
    'original_key' => 'original_tenant_id',  // For super admin tenant switching
],
```

#### Middleware Configuration

Control middleware behavior:

```php
'middleware' => [
    'identify' => env('TENANT_IDENTIFICATION_ENABLED', true),
    'enable_switching' => env('TENANT_SWITCHING_ENABLED', true),
    'switch_parameter' => 'switch_tenant',  // URL parameter for switching
],
```

- `identify`: Enable/disable automatic tenant identification
- `enable_switching`: Enable/disable super admin tenant switching
- `switch_parameter`: The URL parameter name (e.g., `?switch_tenant=1`)

#### Fallback Behavior

Configure behavior when tenant identification fails:

```php
'fallback' => [
    'not_found_route' => null,      // Redirect when tenant not found
    'no_context_route' => null,     // Redirect when no tenant context
    'debug_mode' => env('APP_DEBUG', false),  // Show detailed errors
],
```

Set routes to redirect to, or `null` to show 404 errors.

#### Default Tenant Settings

Default settings applied when provisioning new tenants:

```php
'defaults' => [
    'is_active' => true,
    'branding' => [
        'logo' => null,
        'favicon' => null,
        'name' => null,
        'tagline' => null,
        'primary_color' => '#4F46E5',
        'secondary_color' => '#10B981',
    ],
    'locale' => 'en',
    'timezone' => 'UTC',
    'currency' => 'USD',
],
```

#### Provisioning Configuration

Settings related to tenant provisioning:

```php
'provisioning' => [
    'enable_registration' => env('TENANT_REGISTRATION_ENABLED', false),
    'require_verification' => env('TENANT_VERIFICATION_REQUIRED', true),
    'default_plan' => env('TENANT_DEFAULT_PLAN', null),
    'create_defaults' => true,
],
```

- `enable_registration`: Allow public tenant registration
- `require_verification`: Require email verification for new tenant admins
- `default_plan`: Default subscription plan for new tenants
- `create_defaults`: Auto-create default roles and permissions

#### Resource Quotas

Default resource limits for new tenants:

```php
'quotas' => [
    'max_users' => null,        // Maximum users (null = unlimited)
    'max_contacts' => null,     // Maximum contacts
    'max_leads' => null,        // Maximum leads
    'max_storage_mb' => null,   // Maximum storage in MB
    'strict_mode' => false,     // Enforce quotas strictly
],
```

These can be overridden by subscription plans.

#### Caching Configuration

Configure caching behavior for tenant settings:

```php
'cache' => [
    'enabled' => env('TENANT_CACHE_ENABLED', true),
    'ttl' => env('TENANT_CACHE_TTL', 60),  // Cache TTL in minutes
    'prefix' => 'tenant:',                 // Cache key prefix
],
```

### Environment Variables

Add these to your `.env` file to customize tenant behavior:

```env
# Tenant Identification
TENANT_IDENTIFICATION=domain_or_subdomain
TENANT_CENTRAL_DOMAIN=https://central.example.com

# Database Strategy
TENANT_DATABASE_STRATEGY=single

# Middleware
TENANT_IDENTIFICATION_ENABLED=true
TENANT_SWITCHING_ENABLED=true

# Provisioning
TENANT_REGISTRATION_ENABLED=false
TENANT_VERIFICATION_REQUIRED=true
TENANT_DEFAULT_PLAN=free

# Caching
TENANT_CACHE_ENABLED=true
TENANT_CACHE_TTL=60
```

## Usage

### Applying Tenant Scope to Models

To make a model tenant-aware, simply use the `BelongsToTenant` trait:

```php
<?php

namespace Webkul\Lead\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Tenant\Traits\BelongsToTenant;

class Lead extends Model
{
    use BelongsToTenant;

    // Your model code...
}
```

This will automatically:
- Filter all queries by `tenant_id`
- Set `tenant_id` when creating new records
- Add a `tenant()` relationship to the model

### Setting Current Tenant

```php
// Set tenant by instance
$tenant = Tenant::find(1);
setTenant($tenant);

// Set tenant by ID
setTenant(1);

// Get current tenant
$currentTenant = tenant();

// Get current tenant ID
$tenantId = tenantId();

// Check if tenant is set
if (hasTenant()) {
    // Tenant is set
}
```

### Bypassing Tenant Scope

Sometimes you need to query across all tenants (e.g., super admin operations):

```php
// Get all leads without tenant filtering
$allLeads = Lead::withoutTenantScope()->get();

// Or use the allTenants() alias
$allLeads = Lead::allTenants()->get();

// Query specific tenant
$tenant2Leads = Lead::withTenant(2)->get();
```

### Model Methods

Models using `BelongsToTenant` trait have these additional methods:

```php
// Get tenant relationship
$lead->tenant;

// Check if model is scoped to a tenant
if ($lead->isTenantScoped()) {
    // Has a tenant_id
}

// Check if model belongs to current tenant
if ($lead->belongsToCurrentTenant()) {
    // Belongs to the current tenant
}
```

## Architecture

### Components

- **TenantScope**: The Eloquent global scope that filters queries by tenant_id
- **BelongsToTenant**: Trait to apply scope to models
- **Helpers**: Helper functions for tenant management (`tenant()`, `setTenant()`, `tenantId()`, `hasTenant()`)
- **Service Provider**: Registers tenant instance in service container

### Global Scope Behavior

The `TenantScope` is automatically applied to all queries:

```php
// These queries are automatically filtered by tenant_id
Lead::all();
Lead::where('status', 'active')->get();
$user->leads; // Relationships are also scoped
```
