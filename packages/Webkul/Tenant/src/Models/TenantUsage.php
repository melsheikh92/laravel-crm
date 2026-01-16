<?php

namespace Webkul\Tenant\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Tenant\Contracts\TenantUsage as TenantUsageContract;

class TenantUsage extends Model implements TenantUsageContract
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'tenant_id',
        'users_count',
        'contacts_count',
        'leads_count',
        'activities_count',
        'storage_used_mb',
        'last_calculated_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'users_count'        => 'integer',
        'contacts_count'     => 'integer',
        'leads_count'        => 'integer',
        'activities_count'   => 'integer',
        'storage_used_mb'    => 'integer',
        'last_calculated_at' => 'datetime',
    ];

    /**
     * Get the tenant that owns the usage record.
     */
    public function tenant()
    {
        return $this->belongsTo(TenantProxy::modelClass());
    }

    /**
     * Increment a specific resource count.
     *
     * @param  string  $resource
     * @param  int  $amount
     * @return bool
     */
    public function incrementResource(string $resource, int $amount = 1): bool
    {
        $field = $resource . '_count';

        if (!array_key_exists($field, $this->attributes)) {
            return false;
        }

        return $this->increment($field, $amount);
    }

    /**
     * Decrement a specific resource count.
     *
     * @param  string  $resource
     * @param  int  $amount
     * @return bool
     */
    public function decrementResource(string $resource, int $amount = 1): bool
    {
        $field = $resource . '_count';

        if (!array_key_exists($field, $this->attributes)) {
            return false;
        }

        return $this->decrement($field, $amount);
    }

    /**
     * Get the count for a specific resource.
     *
     * @param  string  $resource
     * @return int
     */
    public function getResourceCount(string $resource): int
    {
        $field = $resource . '_count';

        return (int) ($this->$field ?? 0);
    }

    /**
     * Update the last calculated timestamp.
     *
     * @return bool
     */
    public function touchLastCalculated(): bool
    {
        $this->last_calculated_at = $this->freshTimestamp();

        return $this->save();
    }

    /**
     * Get usage as a percentage of plan limits.
     *
     * @param  array  $limits
     * @return array
     */
    public function getUsagePercentages(array $limits): array
    {
        $percentages = [];

        foreach ($limits as $resource => $limit) {
            if ($limit === null) {
                // Unlimited
                $percentages[$resource] = 0;
                continue;
            }

            $count = $this->getResourceCount($resource);
            $percentages[$resource] = $limit > 0 ? min(100, ($count / $limit) * 100) : 100;
        }

        return $percentages;
    }

    /**
     * Check if any resource has exceeded its limit.
     *
     * @param  array  $limits
     * @return bool
     */
    public function hasExceededLimits(array $limits): bool
    {
        foreach ($limits as $resource => $limit) {
            if ($limit === null) {
                continue; // Unlimited
            }

            $count = $this->getResourceCount($resource);

            if ($count > $limit) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the first resource that has exceeded its limit.
     *
     * @param  array  $limits
     * @return string|null
     */
    public function getExceededResource(array $limits): ?string
    {
        foreach ($limits as $resource => $limit) {
            if ($limit === null) {
                continue; // Unlimited
            }

            $count = $this->getResourceCount($resource);

            if ($count > $limit) {
                return $resource;
            }
        }

        return null;
    }

    /**
     * Recalculate all counts from actual database records.
     *
     * @return bool
     */
    public function recalculate(): bool
    {
        $tenant = $this->tenant;

        if (!$tenant) {
            return false;
        }

        // Count users for this tenant
        $this->users_count = \Webkul\User\Models\User::where('tenant_id', $tenant->id)->count();

        // Count contacts (persons) for this tenant
        $this->contacts_count = \Webkul\Contact\Models\Person::where('tenant_id', $tenant->id)->count();

        // Count leads for this tenant
        $this->leads_count = \Webkul\Lead\Models\Lead::where('tenant_id', $tenant->id)->count();

        // Count activities for this tenant
        $this->activities_count = \Webkul\Activity\Models\Activity::where('tenant_id', $tenant->id)->count();

        // Note: Storage calculation requires scanning uploaded files
        // This can be resource-intensive, so we'll update it separately
        // $this->storage_used_mb = $this->calculateStorageUsage();

        $this->last_calculated_at = $this->freshTimestamp();

        return $this->save();
    }

    /**
     * Calculate storage usage for tenant.
     *
     * @return int
     */
    public function calculateStorageUsage(): int
    {
        $tenant = $this->tenant;

        if (!$tenant) {
            return 0;
        }

        // This is a simplified calculation
        // In production, you might want to scan the actual storage directory
        // or track file uploads separately
        $totalSize = 0;

        // Calculate from activity files
        $files = \Webkul\Activity\Models\File::where('tenant_id', $tenant->id)->get();
        foreach ($files as $file) {
            if (file_exists(storage_path('app/' . $file->path))) {
                $totalSize += filesize(storage_path('app/' . $file->path));
            }
        }

        // Convert to MB
        return (int) ceil($totalSize / (1024 * 1024));
    }

    /**
     * Scope a query to find usage by tenant.
     */
    public function scopeForTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    /**
     * Get or create usage record for a tenant.
     *
     * @param  int  $tenantId
     * @return self
     */
    public static function getOrCreateForTenant(int $tenantId): self
    {
        $usage = static::forTenant($tenantId)->first();

        if (!$usage) {
            $usage = new static();
            $usage->tenant_id = $tenantId;
            $usage->users_count = 0;
            $usage->contacts_count = 0;
            $usage->leads_count = 0;
            $usage->activities_count = 0;
            $usage->storage_used_mb = 0;
            $usage->save();
        }

        return $usage;
    }
}
