<?php

namespace Webkul\Tenant\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Webkul\Tenant\Contracts\TenantSubscription as TenantSubscriptionContract;

class TenantSubscription extends Model implements TenantSubscriptionContract
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'tenant_id',
        'plan_id',
        'starts_at',
        'ends_at',
        'trial_ends_at',
        'status',
        'gateway_type',
        'gateway_subscription_id',
        'payment_method_id',
        'gateway_data',
        'payment_failure_count',
        'grace_period_ends_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'starts_at'              => 'datetime',
        'ends_at'                => 'datetime',
        'trial_ends_at'          => 'datetime',
        'grace_period_ends_at'   => 'datetime',
        'gateway_data'           => 'array',
    ];

    /**
     * Get the tenant that owns the subscription.
     */
    public function tenant()
    {
        return $this->belongsTo(TenantProxy::modelClass());
    }

    /**
     * Get the subscription plan for the subscription.
     */
    public function plan()
    {
        return $this->belongsTo(SubscriptionPlanProxy::modelClass(), 'plan_id');
    }

    /**
     * Get the invoices for the subscription.
     */
    public function invoices()
    {
        return $this->hasMany(InvoiceProxy::modelClass());
    }

    /**
     * Get the payment method for the subscription.
     */
    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethodProxy::modelClass());
    }

    /**
     * Scope a query to only include active subscriptions.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>', Carbon::now());
            });
    }

    /**
     * Scope a query to only include cancelled subscriptions.
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    /**
     * Scope a query to only include subscriptions on trial.
     */
    public function scopeOnTrial($query)
    {
        return $query->where('status', 'trial')
            ->where('trial_ends_at', '>', Carbon::now());
    }

    /**
     * Scope a query to only include expired subscriptions.
     */
    public function scopeExpired($query)
    {
        return $query->where('status', 'expired')
            ->orWhere(function ($q) {
                $q->whereNotNull('ends_at')
                    ->where('ends_at', '<=', Carbon::now());
            });
    }

    /**
     * Check if the subscription is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active'
            && (!$this->ends_at || $this->ends_at->isFuture());
    }

    /**
     * Check if the subscription is cancelled.
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Check if the subscription is on trial.
     */
    public function isOnTrial(): bool
    {
        return $this->status === 'trial'
            && $this->trial_ends_at
            && $this->trial_ends_at->isFuture();
    }

    /**
     * Check if the subscription is expired.
     */
    public function isExpired(): bool
    {
        if ($this->status === 'expired') {
            return true;
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return true;
        }

        return false;
    }

    /**
     * Check if the subscription is in grace period.
     */
    public function isInGracePeriod(): bool
    {
        return $this->status === 'past_due'
            && $this->grace_period_ends_at
            && $this->grace_period_ends_at->isFuture();
    }

    /**
     * Check if auto-renewal is disabled for this subscription.
     */
    public function isAutoRenewalDisabled(): bool
    {
        return isset($this->gateway_data['cancel_at_period_end'])
            && $this->gateway_data['cancel_at_period_end'] === true;
    }

    /**
     * Cancel the subscription.
     */
    public function cancel(): bool
    {
        $this->status = 'cancelled';

        return $this->save();
    }

    /**
     * Mark the subscription as expired.
     */
    public function markAsExpired(): bool
    {
        $this->status = 'expired';

        return $this->save();
    }

    /**
     * Get the remaining days in the subscription.
     */
    public function getRemainingDays(): ?int
    {
        if (!$this->ends_at) {
            return null;
        }

        return Carbon::now()->diffInDays($this->ends_at, false);
    }

    /**
     * Get the remaining trial days.
     */
    public function getRemainingTrialDays(): ?int
    {
        if (!$this->trial_ends_at) {
            return null;
        }

        return Carbon::now()->diffInDays($this->trial_ends_at, false);
    }
}
