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

Publish the configuration file:

```bash
php artisan vendor:publish --provider="Webkul\Tenant\Providers\TenantServiceProvider"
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
