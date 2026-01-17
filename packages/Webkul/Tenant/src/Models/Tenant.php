<?php

namespace Webkul\Tenant\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Webkul\Tenant\Contracts\Tenant as TenantContract;

class Tenant extends Model implements TenantContract
{
    use SoftDeletes;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'domain',
        'subdomain',
        'database',
        'is_active',
        'settings',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'is_active' => 'boolean',
        'settings'  => 'array',
    ];

    /**
     * Get the subscription for the tenant.
     */
    public function subscription()
    {
        return $this->hasOne(TenantSubscriptionProxy::modelClass());
    }

    /**
     * Get the usage record for the tenant.
     */
    public function usage()
    {
        return $this->hasOne(TenantUsageProxy::modelClass());
    }

    /**
     * Get the invoices for the tenant.
     */
    public function invoices()
    {
        return $this->hasMany(InvoiceProxy::modelClass());
    }

    /**
     * Scope to filter active tenants.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', 1);
    }

    /**
     * Scope to filter inactive tenants.
     */
    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('is_active', 0);
    }

    /**
     * Find tenant by domain.
     */
    public static function findByDomain(string $domain): ?self
    {
        return static::where('domain', $domain)
            ->active()
            ->first();
    }

    /**
     * Find tenant by subdomain.
     */
    public static function findBySubdomain(string $subdomain): ?self
    {
        return static::where('subdomain', $subdomain)
            ->active()
            ->first();
    }

    /**
     * Match tenant by host (domain or subdomain pattern).
     *
     * @param  string  $host
     * @return static|null
     */
    public static function matchDomain(string $host): ?self
    {
        // First try exact domain match
        $tenant = static::findByDomain($host);

        if ($tenant) {
            return $tenant;
        }

        // Try subdomain match - extract subdomain from host
        $parts = explode('.', $host);

        if (count($parts) > 1) {
            $subdomain = $parts[0];
            $tenant = static::findBySubdomain($subdomain);
        }

        return $tenant;
    }

    /**
     * Check if tenant is active.
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Activate the tenant.
     */
    public function activate(): bool
    {
        $this->is_active = true;

        return $this->save();
    }

    /**
     * Deactivate the tenant.
     */
    public function deactivate(): bool
    {
        $this->is_active = false;

        return $this->save();
    }

    /**
     * Get a setting value.
     *
     * @param  string  $key
     * @param  mixed  $default
     * @return mixed
     */
    public function getSetting(string $key, $default = null)
    {
        $settings = $this->settings ?? [];

        return $settings[$key] ?? $default;
    }

    /**
     * Set a setting value.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return bool
     */
    public function setSetting(string $key, $value): bool
    {
        $settings = $this->settings ?? [];
        $settings[$key] = $value;
        $this->settings = $settings;

        return $this->save();
    }

    /**
     * Get all settings.
     */
    public function getSettings(): array
    {
        return $this->settings ?? [];
    }

    /**
     * Set multiple settings at once.
     */
    public function setSettings(array $settings): bool
    {
        $this->settings = array_merge($this->settings ?? [], $settings);

        return $this->save();
    }

    /**
     * Check if setting exists.
     */
    public function hasSetting(string $key): bool
    {
        $settings = $this->settings ?? [];

        return array_key_exists($key, $settings);
    }

    /**
     * Remove a setting.
     */
    public function removeSetting(string $key): bool
    {
        $settings = $this->settings ?? [];

        if (array_key_exists($key, $settings)) {
            unset($settings[$key]);
            $this->settings = $settings;

            return $this->save();
        }

        return false;
    }

    /**
     * Get the full URL for the tenant.
     */
    public function getUrl(): string
    {
        if ($this->domain) {
            return 'https://' . $this->domain;
        }

        if ($this->subdomain) {
            $baseDomain = config('tenant.central_domain', config('app.url'));
            $baseDomain = parse_url($baseDomain, PHP_URL_HOST) ?? $baseDomain;

            return 'https://' . $this->subdomain . '.' . $baseDomain;
        }

        return config('app.url');
    }
}
