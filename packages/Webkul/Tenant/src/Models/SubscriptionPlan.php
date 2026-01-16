<?php

namespace Webkul\Tenant\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Tenant\Contracts\SubscriptionPlan as SubscriptionPlanContract;

class SubscriptionPlan extends Model implements SubscriptionPlanContract
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'code',
        'description',
        'price',
        'currency',
        'billing_interval',
        'trial_days',
        'max_users',
        'max_contacts',
        'max_leads',
        'max_storage_mb',
        'features',
        'is_active',
        'sort_order',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'price'          => 'decimal:4',
        'is_active'      => 'boolean',
        'features'       => 'array',
        'max_users'      => 'integer',
        'max_contacts'   => 'integer',
        'max_leads'      => 'integer',
        'max_storage_mb' => 'integer',
        'trial_days'     => 'integer',
        'sort_order'     => 'integer',
    ];

    /**
     * Scope a query to only include active plans.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    /**
     * Scope a query to filter by billing interval.
     */
    public function scopeWithBillingInterval($query, $interval)
    {
        return $query->where('billing_interval', $interval);
    }

    /**
     * Get the subscriptions for the plan.
     */
    public function subscriptions()
    {
        return $this->hasMany(TenantSubscriptionProxy::modelClass(), 'plan_id');
    }

    /**
     * Check if the plan has a specific resource limit.
     */
    public function hasLimit(string $resource): bool
    {
        $field = 'max_' . $resource;

        return !is_null($this->$field);
    }

    /**
     * Get the limit for a specific resource.
     *
     * @param  string  $resource
     * @return int|null
     */
    public function getLimit(string $resource): ?int
    {
        $field = 'max_' . $resource;

        return $this->$field;
    }

    /**
     * Check if the plan supports a specific feature.
     */
    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features ?? []);
    }

    /**
     * Get the display price with currency.
     */
    public function getDisplayPrice(): string
    {
        return number_format($this->price, 2) . ' ' . $this->currency;
    }

    /**
     * Get the billing interval label.
     */
    public function getBillingIntervalLabel(): string
    {
        return match($this->billing_interval) {
            'monthly'   => 'Monthly',
            'quarterly' => 'Quarterly',
            'yearly'    => 'Yearly',
            default     => $this->billing_interval,
        };
    }

    /**
     * Get the trial period label.
     */
    public function getTrialPeriodLabel(): ?string
    {
        if (!$this->trial_days) {
            return null;
        }

        return $this->trial_days . ' day' . ($this->trial_days > 1 ? 's' : '');
    }
}
