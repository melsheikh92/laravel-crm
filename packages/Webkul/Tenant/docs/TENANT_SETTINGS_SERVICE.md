# Tenant Settings Service

## Overview

The `TenantSettings` service provides a cached, type-safe way to manage tenant-specific configuration settings. It integrates with the `TenantSetting` model and provides automatic fallback to default values.

## Features

- **Caching**: Settings are cached per-tenant for optimal performance
- **Type Safety**: Support for multiple data types (string, integer, float, boolean, json/array)
- **Fallback Values**: Automatic fallback to default values from config
- **Bulk Operations**: Get/set multiple settings at once
- **Helper Functions**: Global helper functions for easy access

## Configuration

Settings caching is configured in `config/tenant.php`:

```php
'cache' => [
    'enabled' => env('TENANT_CACHE_ENABLED', true),
    'ttl' => env('TENANT_CACHE_TTL', 60), // minutes
    'prefix' => 'tenant:',
],
```

## Usage

### Using Helper Functions (Recommended)

#### Get a Setting

```php
// Get a setting with fallback to default
$logo = tenant_setting('branding.logo');
$locale = tenant_setting('locale', 'en');
$isActive = tenant_setting('features.notifications', true);
```

#### Set a Setting

```php
// Set a string value
set_tenant_setting('company_name', 'Acme Corp');

// Set a boolean value
set_tenant_setting('features.notifications', true, 'boolean');

// Set an integer value
set_tenant_setting('max_users', 50, 'integer');

// Set a JSON value
set_tenant_setting('features', ['notifications' => true, 'api' => false], 'json');
```

#### Check if Setting Exists

```php
if (has_tenant_setting('branding.logo')) {
    // Logo is configured
}
```

#### Forget a Setting

```php
forget_tenant_setting('temp_cache_key');
```

### Using the Service Class Directly

```php
use Webkul\Tenant\Services\TenantSettings;

$settings = app(TenantSettings::class);

// Get a setting
$value = $settings->get('branding.primary_color', '#4F46E5');

// Set a setting
$settings->set('branding.primary_color', '#FF0000');

// Check if setting exists
if ($settings->has('branding.logo')) {
    // ...
}

// Get all settings
$allSettings = $settings->all();

// Set multiple settings
$settings->setMultiple([
    'branding.logo' => '/path/to/logo.png',
    'branding.primary_color' => '#FF0000',
    'locale' => 'en',
]);

// Get multiple settings
$values = $settings->getMultiple(['locale', 'timezone', 'currency']);

// Clear cache
$settings->clearCache();
$settings->clearCache('branding.logo'); // Clear specific key
```

### Working with Different Tenants

```php
use Webkul\Tenant\Services\TenantSettings;

// Get settings for a specific tenant
$settings = TenantSettings::forTenant($tenantId);
$value = $settings->get('locale', 'en');

// Or change the tenant on an existing instance
$settings->setTenant($tenantId);
```

## Supported Data Types

The service supports the following data types:

- **string** (default): Text values
- **integer** / **int**: Whole numbers
- **float** / **double**: Decimal numbers
- **boolean** / **bool**: true/false values
- **json** / **array**: Arrays and objects

### Type Examples

```php
// String
set_tenant_setting('company_name', 'Acme Corp');

// Integer
set_tenant_setting('max_users', 100, 'integer');

// Float
set_tenant_setting('tax_rate', 0.15, 'float');

// Boolean
set_tenant_setting('notifications_enabled', true, 'boolean');

// JSON/Array
set_tenant_setting('features', [
    'notifications' => true,
    'api_access' => false,
    'storage_mb' => 5000,
], 'json');
```

## Default Values

Default values are defined in `config/tenant.php` under the `defaults` key:

```php
'defaults' => [
    'branding' => [
        'logo' => null,
        'primary_color' => '#4F46E5',
        'secondary_color' => '#10B981',
    ],
    'locale' => 'en',
    'timezone' => 'UTC',
    'currency' => 'USD',
],
```

When you call `tenant_setting('branding.primary_color')`, it will:
1. Check if the tenant has a custom value (with caching)
2. If not found, return the default `#4F46E5`
3. If no default, return your provided fallback or `null`

## Caching Behavior

The service uses a two-level caching strategy:

### Memory Cache
- Settings loaded in memory during the request
- Automatically cleared when settings are updated
- Fastest access for repeated lookups

### Persistent Cache
- Uses Laravel's cache system (Redis, Memcached, etc.)
- Configurable TTL (default: 60 minutes)
- Automatically cleared when settings are updated
- Shared across multiple requests

### Cache Clearing

Caches are automatically cleared when:
- A setting is updated via `set()` or `setMultiple()`
- A setting is deleted via `forget()`
- You manually call `clearCache()`

## Performance Considerations

1. **Enable Caching**: Ensure `TENANT_CACHE_ENABLED=true` in production
2. **Cache TTL**: Adjust TTL based on how often settings change
3. **Bulk Operations**: Use `setMultiple()` and `getMultiple()` for multiple settings
4. **All Settings**: Use `all()` to load all settings at once if needed

## Examples

### Example 1: Tenant Branding

```php
// Get branding settings
$logo = tenant_setting('branding.logo');
$primaryColor = tenant_setting('branding.primary_color');
$companyName = tenant_setting('branding.name');

// Update branding
set_tenant_setting('branding.logo', $uploadedPath);
set_tenant_setting('branding.primary_color', '#FF0000');
set_tenant_setting('branding.name', 'New Company Name');
```

### Example 2: Feature Flags

```php
// Check if feature is enabled
if (tenant_setting('features.api_access', false)) {
    // Enable API routes
}

// Enable feature for tenant
set_tenant_setting('features.api_access', true, 'boolean');
```

### Example 3: Locale Configuration

```php
// Set tenant locale
set_tenant_setting('locale', 'fr');
set_tenant_setting('timezone', 'Europe/Paris');
set_tenant_setting('currency', 'EUR');

// Get locale in controller
$locale = tenant_setting('locale', 'en');
app()->setLocale($locale);
```

### Example 4: Bulk Updates

```php
// Update multiple settings at once
tenant_settings()->setMultiple([
    'branding.logo' => $logoPath,
    'branding.primary_color' => $color,
    'branding.secondary_color' => $secondaryColor,
    'locale' => 'en',
    'timezone' => 'UTC',
]);
```

### Example 5: Working with JSON Settings

```php
// Set complex configuration
$config = [
    'email' => [
        'smtp_host' => 'smtp.example.com',
        'smtp_port' => 587,
        'from_address' => 'noreply@example.com',
    ],
    'sms' => [
        'provider' => 'twilio',
        'enabled' => true,
    ],
];

set_tenant_setting('integrations', $config, 'json');

// Retrieve and use
$integrations = tenant_setting('integrations');
$smtpHost = $integrations['email']['smtp_host'] ?? null;
```

## API Reference

### TenantSettings Service

#### Methods

- `get(string $key, $default = null): mixed` - Get a setting value
- `set(string $key, $value, string $type = 'string'): bool` - Set a setting value
- `has(string $key): bool` - Check if setting exists
- `forget(string $key): bool` - Delete a setting
- `all(): array` - Get all settings for tenant
- `setMultiple(array $settings): bool` - Set multiple settings
- `getMultiple(array $keys, $default = null): array` - Get multiple settings
- `clearCache(?string $key = null): void` - Clear cache
- `setTenant($tenant): self` - Set the tenant context
- `getTenant(): ?Tenant` - Get the current tenant
- `static forTenant(int $tenantId): self` - Create instance for specific tenant

### Helper Functions

- `tenant_settings(): TenantSettings` - Get service instance
- `tenant_setting(string $key, $default = null): mixed` - Get a setting
- `set_tenant_setting(string $key, $value, string $type = 'string'): bool` - Set a setting
- `has_tenant_setting(string $key): bool` - Check if setting exists
- `forget_tenant_setting(string $key): bool` - Delete a setting

## Best Practices

1. **Always Use Defaults**: Provide sensible defaults for all settings
2. **Type Specification**: Always specify the type when setting non-string values
3. **Dot Notation**: Use dot notation for hierarchical settings (e.g., `branding.logo`)
4. **Bulk Updates**: Use `setMultiple()` for updating multiple related settings
5. **Cache Management**: Let the service handle caching automatically
6. **Validation**: Validate values before storing them
7. **Environment Checks**: Check if tenant context exists before using settings

## Error Handling

The service gracefully handles missing tenants:

```php
// Returns default value if no tenant context
$value = tenant_setting('some.key', 'default');

// Returns false if no tenant context
$success = set_tenant_setting('some.key', 'value');

// Returns false if no tenant context
$exists = has_tenant_setting('some.key'); // Checks defaults
```

## Testing

```php
use Webkul\Tenant\Services\TenantSettings;
use Webkul\Tenant\Models\Tenant;

// Create test tenant
$tenant = Tenant::factory()->create();

// Get settings for tenant
$settings = TenantSettings::forTenant($tenant->id);

// Set and get
$settings->set('test_key', 'test_value');
$value = $settings->get('test_key');
$this->assertEquals('test_value', $value);

// Test default
$defaultValue = $settings->get('nonexistent', 'default');
$this->assertEquals('default', $defaultValue);

// Test type casting
$settings->set('count', 42, 'integer');
$this->assertSame(42, $settings->get('count'));

// Test boolean
$settings->set('enabled', true, 'boolean');
$this->assertTrue($settings->get('enabled'));

// Test JSON
$data = ['foo' => 'bar'];
$settings->set('config', $data, 'json');
$this->assertEquals($data, $settings->get('config'));
```

## Troubleshooting

### Settings Not Persisting

- Verify database connection is working
- Check that tenant_id is correct
- Ensure migrations have been run

### Cache Issues

- Clear cache: `php artisan cache:clear`
- Check cache configuration in `.env`
- Verify cache driver is working

### Type Issues

- Always specify type for non-string values
- Use correct type names: 'string', 'integer', 'float', 'boolean', 'json'
- Retrieve values using the same type used to store them

### Default Values Not Working

- Check `config/tenant.php` defaults section
- Use dot notation for nested defaults: `branding.logo`
- Ensure config is cached: `php artisan config:clear`
