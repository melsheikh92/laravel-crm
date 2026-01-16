<?php

namespace Webkul\Tenant\Services;

use Illuminate\Support\Facades\Cache;
use Webkul\Tenant\Contracts\Tenant as TenantContract;
use Webkul\Tenant\Models\TenantSetting;

class TenantSettings
{
    /**
     * The tenant instance.
     *
     * @var \Webkul\Tenant\Contracts\Tenant|null
     */
    protected ?TenantContract $tenant;

    /**
     * Cache of all settings for the current tenant.
     *
     * @var array|null
     */
    protected ?array $settingsCache = null;

    /**
     * Create a new TenantSettings instance.
     *
     * @param  \Webkul\Tenant\Contracts\Tenant|null  $tenant
     * @return void
     */
    public function __construct($tenant = null)
    {
        $this->tenant = $tenant;
    }

    /**
     * Set the tenant instance.
     *
     * @param  \Webkul\Tenant\Contracts\Tenant|int|null  $tenant
     * @return self
     */
    public function setTenant($tenant): self
    {
        if (is_int($tenant)) {
            $tenant = \Webkul\Tenant\Models\Tenant::find($tenant);
        }

        $this->tenant = $tenant;
        $this->settingsCache = null;

        return $this;
    }

    /**
     * Get the current tenant instance.
     *
     * @return \Webkul\Tenant\Contracts\Tenant|null
     */
    public function getTenant(): ?TenantContract
    {
        return $this->tenant;
    }

    /**
     * Get a setting value.
     *
     * @param  string  $key
     * @param  mixed  $default
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        if (!$this->tenant) {
            return $this->getDefault($key, $default);
        }

        $cacheKey = $this->getCacheKey($key);

        // Try memory cache first
        if ($this->settingsCache !== null && array_key_exists($key, $this->settingsCache)) {
            return $this->settingsCache[$key];
        }

        // Try persistent cache
        if ($this->isCachingEnabled()) {
            $cached = Cache::get($cacheKey);

            if ($cached !== null) {
                return $cached;
            }
        }

        // Fetch from database
        $setting = TenantSetting::forKey($key)
            ->where('tenant_id', $this->tenant->id)
            ->first();

        if ($setting) {
            $value = $setting->getTypedValue($default);
        } else {
            $value = $this->getDefault($key, $default);
        }

        // Store in caches
        if ($this->settingsCache !== null) {
            $this->settingsCache[$key] = $value;
        }

        if ($this->isCachingEnabled()) {
            $this->storeInCache($cacheKey, $value);
        }

        return $value;
    }

    /**
     * Set a setting value.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @param  string  $type
     * @return bool
     */
    public function set(string $key, $value, string $type = 'string'): bool
    {
        if (!$this->tenant) {
            return false;
        }

        $setting = TenantSetting::forKey($key)
            ->where('tenant_id', $this->tenant->id)
            ->first();

        if ($setting) {
            $setting->setTypedValue($value, $type);
            $setting->save();
        } else {
            $setting = new TenantSetting();
            $setting->tenant_id = $this->tenant->id;
            $setting->key = $key;
            $setting->setTypedValue($value, $type);
            $setting->save();
        }

        // Clear caches
        $this->clearCache($key);

        return true;
    }

    /**
     * Check if a setting exists.
     *
     * @param  string  $key
     * @return bool
     */
    public function has(string $key): bool
    {
        if (!$this->tenant) {
            return $this->hasDefault($key);
        }

        // Check memory cache
        if ($this->settingsCache !== null && array_key_exists($key, $this->settingsCache)) {
            return true;
        }

        // Check persistent cache
        $cacheKey = $this->getCacheKey($key);
        if ($this->isCachingEnabled() && Cache::has($cacheKey)) {
            return true;
        }

        // Check database
        return TenantSetting::forKey($key)
            ->where('tenant_id', $this->tenant->id)
            ->exists();
    }

    /**
     * Forget/remove a setting.
     *
     * @param  string  $key
     * @return bool
     */
    public function forget(string $key): bool
    {
        if (!$this->tenant) {
            return false;
        }

        $deleted = TenantSetting::forKey($key)
            ->where('tenant_id', $this->tenant->id)
            ->delete();

        if ($deleted) {
            $this->clearCache($key);
        }

        return (bool) $deleted;
    }

    /**
     * Get all settings for the tenant.
     *
     * @return array
     */
    public function all(): array
    {
        if (!$this->tenant) {
            return [];
        }

        // Load from database if not cached
        if ($this->settingsCache === null) {
            $settings = TenantSetting::where('tenant_id', $this->tenant->id)->get();

            $this->settingsCache = [];

            foreach ($settings as $setting) {
                $this->settingsCache[$setting->key] = $setting->getTypedValue();
            }
        }

        return $this->settingsCache;
    }

    /**
     * Set multiple settings at once.
     *
     * @param  array  $settings
     * @return bool
     */
    public function setMultiple(array $settings): bool
    {
        if (!$this->tenant) {
            return false;
        }

        foreach ($settings as $key => $value) {
            $this->set($key, $value);
        }

        return true;
    }

    /**
     * Get multiple settings at once.
     *
     * @param  array  $keys
     * @param  mixed  $default
     * @return array
     */
    public function getMultiple(array $keys, $default = null): array
    {
        $results = [];

        foreach ($keys as $key) {
            $results[$key] = $this->get($key, $default);
        }

        return $results;
    }

    /**
     * Clear all settings cache for the tenant.
     *
     * @return void
     */
    public function clearCache(?string $key = null): void
    {
        $this->settingsCache = null;

        if (!$this->tenant) {
            return;
        }

        if ($key !== null) {
            // Clear specific key cache
            $cacheKey = $this->getCacheKey($key);
            if ($this->isCachingEnabled()) {
                Cache::forget($cacheKey);
            }
        } else {
            // Clear all tenant settings cache
            $prefix = $this->getCachePrefix();
            if ($this->isCachingEnabled()) {
                // Note: This only works if cache driver supports tagging
                // Otherwise individual keys will expire naturally
                if (method_exists(Cache::getStore(), 'tags')) {
                    Cache::tags([$prefix])->flush();
                }
            }
        }
    }

    /**
     * Get a default value from config.
     *
     * @param  string  $key
     * @param  mixed  $default
     * @return mixed
     */
    protected function getDefault(string $key, $default = null)
    {
        // Support dot notation for nested defaults
        $defaults = config('tenant.defaults', []);

        // Check for nested keys (e.g., 'branding.logo')
        if (str_contains($key, '.')) {
            $parts = explode('.', $key);
            $value = $defaults;

            foreach ($parts as $part) {
                if (is_array($value) && isset($value[$part])) {
                    $value = $value[$part];
                } else {
                    return $default;
                }
            }

            return $value;
        }

        return $defaults[$key] ?? $default;
    }

    /**
     * Check if a default value exists.
     *
     * @param  string  $key
     * @return bool
     */
    protected function hasDefault(string $key): bool
    {
        $defaults = config('tenant.defaults', []);

        if (str_contains($key, '.')) {
            $parts = explode('.', $key);
            $value = $defaults;

            foreach ($parts as $part) {
                if (is_array($value) && isset($value[$part])) {
                    $value = $value[$part];
                } else {
                    return false;
                }
            }

            return true;
        }

        return isset($defaults[$key]);
    }

    /**
     * Get the cache key for a setting.
     *
     * @param  string  $key
     * @return string
     */
    protected function getCacheKey(string $key): string
    {
        $prefix = $this->getCachePrefix();

        return sprintf('%s%d:%s', $prefix, $this->tenant->id, $key);
    }

    /**
     * Get the cache prefix for tenant settings.
     *
     * @return string
     */
    protected function getCachePrefix(): string
    {
        return config('tenant.cache.prefix', 'tenant:');
    }

    /**
     * Check if caching is enabled.
     *
     * @return bool
     */
    protected function isCachingEnabled(): bool
    {
        return config('tenant.cache.enabled', true);
    }

    /**
     * Store a value in cache.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return void
     */
    protected function storeInCache(string $key, $value): void
    {
        $ttl = config('tenant.cache.ttl', 60);

        Cache::put($key, $value, $ttl * 60); // Convert minutes to seconds
    }

    /**
     * Get all settings for a specific tenant.
     *
     * @param  int  $tenantId
     * @return self
     */
    public static function forTenant(int $tenantId): self
    {
        return new static($tenantId);
    }
}
