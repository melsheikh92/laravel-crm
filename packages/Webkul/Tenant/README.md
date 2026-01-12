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

The package will be configured in subsequent implementation phases.
