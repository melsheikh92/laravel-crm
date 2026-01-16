<?php

namespace Webkul\Tenant\Services;

use Illuminate\Support\Facades\DB;
use Webkul\Tenant\Models\TenantUsage;
use Webkul\Tenant\Models\TenantUsageProxy;

class UsageTracker
{
    /**
     * Track resource usage for a tenant.
     *
     * @param  int  $tenantId
     * @param  string  $resource
     * @param  string  $action
     * @param  int  $amount
     * @return bool
     */
    public function track(int $tenantId, string $resource, string $action, int $amount = 1): bool
    {
        if (!$tenantId) {
            return false;
        }

        try {
            $usage = TenantUsageProxy::forTenant($tenantId)->first();

            if (!$usage) {
                $usage = TenantUsageProxy::getModel()->newInstance([
                    'tenant_id' => $tenantId,
                    'users_count' => 0,
                    'contacts_count' => 0,
                    'leads_count' => 0,
                    'activities_count' => 0,
                    'storage_used_mb' => 0,
                ]);
                $usage->save();
            }

            if ($action === 'increment') {
                return $usage->incrementResource($resource, $amount);
            } elseif ($action === 'decrement') {
                return $usage->decrementResource($resource, $amount);
            }

            return false;
        } catch (\Exception $e) {
            // Log error but don't break the application
            logger()->error('Usage tracking failed', [
                'tenant_id' => $tenantId,
                'resource' => $resource,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Increment resource usage.
     *
     * @param  int  $tenantId
     * @param  string  $resource
     * @param  int  $amount
     * @return bool
     */
    public function increment(int $tenantId, string $resource, int $amount = 1): bool
    {
        return $this->track($tenantId, $resource, 'increment', $amount);
    }

    /**
     * Decrement resource usage.
     *
     * @param  int  $tenantId
     * @param  string  $resource
     * @param  int  $amount
     * @return bool
     */
    public function decrement(int $tenantId, string $resource, int $amount = 1): bool
    {
        return $this->track($tenantId, $resource, 'decrement', $amount);
    }

    /**
     * Get usage for a tenant.
     *
     * @param  int  $tenantId
     * @return \Webkul\Tenant\Models\TenantUsage|null
     */
    public function getUsage(int $tenantId): ?TenantUsage
    {
        return TenantUsageProxy::forTenant($tenantId)->first();
    }

    /**
     * Get or create usage for a tenant.
     *
     * @param  int  $tenantId
     * @return \Webkul\Tenant\Models\TenantUsage
     */
    public function getOrCreateUsage(int $tenantId): TenantUsage
    {
        return TenantUsageProxy::getOrCreateForTenant($tenantId);
    }

    /**
     * Get usage statistics for a tenant.
     *
     * @param  int  $tenantId
     * @return array
     */
    public function getStatistics(int $tenantId): array
    {
        $usage = $this->getUsage($tenantId);

        if (!$usage) {
            return [
                'users' => 0,
                'contacts' => 0,
                'leads' => 0,
                'activities' => 0,
                'storage_mb' => 0,
            ];
        }

        return [
            'users' => $usage->getResourceCount('users'),
            'contacts' => $usage->getResourceCount('contacts'),
            'leads' => $usage->getResourceCount('leads'),
            'activities' => $usage->getResourceCount('activities'),
            'storage_mb' => $usage->storage_used_mb,
        ];
    }

    /**
     * Recalculate usage for a tenant from actual data.
     *
     * @param  int  $tenantId
     * @return bool
     */
    public function recalculate(int $tenantId): bool
    {
        $usage = $this->getOrCreateUsage($tenantId);

        return $usage->recalculate();
    }

    /**
     * Check if tenant has exceeded any limits.
     *
     * @param  int  $tenantId
     * @param  array  $limits
     * @return bool
     */
    public function hasExceededLimits(int $tenantId, array $limits): bool
    {
        $usage = $this->getUsage($tenantId);

        if (!$usage) {
            return false;
        }

        return $usage->hasExceededLimits($limits);
    }

    /**
     * Get the first resource that has exceeded its limit.
     *
     * @param  int  $tenantId
     * @param  array  $limits
     * @return string|null
     */
    public function getExceededResource(int $tenantId, array $limits): ?string
    {
        $usage = $this->getUsage($tenantId);

        if (!$usage) {
            return null;
        }

        return $usage->getExceededResource($limits);
    }

    /**
     * Update storage usage for a tenant.
     *
     * @param  int  $tenantId
     * @param  int  $sizeInBytes
     * @param  string  $action
     * @return bool
     */
    public function trackStorage(int $tenantId, int $sizeInBytes, string $action = 'increment'): bool
    {
        $usage = $this->getOrCreateUsage($tenantId);

        $sizeInMB = (int) ceil($sizeInBytes / (1024 * 1024));

        if ($action === 'increment') {
            $usage->increment('storage_used_mb', $sizeInMB);
        } elseif ($action === 'decrement') {
            $usage->decrement('storage_used_mb', $sizeInMB);
        }

        return true;
    }

    /**
     * Sync usage for all tenants (recalculate from actual data).
     *
     * @param  int|null  $tenantId
     * @return array
     */
    public function syncAll(?int $tenantId = null): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        $query = $tenantId
            ? \Webkul\Tenant\Models\Tenant::where('id', $tenantId)
            : \Webkul\Tenant\Models\Tenant::query();

        $tenants = $query->get();

        foreach ($tenants as $tenant) {
            try {
                $this->recalculate($tenant->id);
                $results['success']++;
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][$tenant->id] = $e->getMessage();
            }
        }

        return $results;
    }

    /**
     * Get usage percentage for a resource.
     *
     * @param  int  $tenantId
     * @param  string  $resource
     * @param  int|null  $limit
     * @return float
     */
    public function getUsagePercentage(int $tenantId, string $resource, ?int $limit): float
    {
        if ($limit === null) {
            return 0; // Unlimited
        }

        $usage = $this->getUsage($tenantId);

        if (!$usage) {
            return 0;
        }

        $count = $usage->getResourceCount($resource);

        return $limit > 0 ? min(100, ($count / $limit) * 100) : 100;
    }

    /**
     * Get all usage percentages for a tenant.
     *
     * @param  int  $tenantId
     * @param  array  $limits
     * @return array
     */
    public function getAllUsagePercentages(int $tenantId, array $limits): array
    {
        $usage = $this->getUsage($tenantId);

        if (!$usage) {
            return array_map(fn() => 0, $limits);
        }

        return $usage->getUsagePercentages($limits);
    }
}
