<?php

namespace Webkul\Tenant\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Webkul\Tenant\Contracts\PaymentMethod as PaymentMethodContract;

class PaymentMethod extends Model implements PaymentMethodContract
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'tenant_id',
        'gateway_type',
        'gateway_customer_id',
        'gateway_payment_method_id',
        'type',
        'brand',
        'last_four',
        'expiry_month',
        'expiry_year',
        'is_default',
        'expires_at',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'is_default' => 'boolean',
        'expires_at' => 'datetime',
        'metadata' => 'array',
    ];

    /**
     * Get the tenant that owns the payment method.
     */
    public function tenant()
    {
        return $this->belongsTo(TenantProxy::modelClass());
    }

    /**
     * Get the invoices associated with the payment method.
     */
    public function invoices()
    {
        return $this->hasMany(InvoiceProxy::modelClass());
    }

    /**
     * Scope a query to only include default payment methods.
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * Scope a query to only include payment methods for a specific gateway.
     */
    public function scopeForGateway($query, string $gateway)
    {
        return $query->where('gateway_type', $gateway);
    }

    /**
     * Check if the payment method is default.
     */
    public function isDefault(): bool
    {
        return $this->is_default;
    }

    /**
     * Mark as the default payment method.
     */
    public function markAsDefault(): bool
    {
        // Remove default status from other payment methods for the same tenant and gateway
        static::where('tenant_id', $this->tenant_id)
            ->where('gateway_type', $this->gateway_type)
            ->where('id', '!=', $this->id)
            ->update(['is_default' => false]);

        $this->is_default = true;

        return $this->save();
    }

    /**
     * Get the display label for the payment method.
     */
    public function getDisplayLabel(): string
    {
        if ($this->type === 'card') {
            $brand = ucfirst($this->brand ?? 'Card');
            $lastFour = $this->last_four ? '**** ' . $this->last_four : '';

            return trim("$brand $lastFour");
        }

        if ($this->type === 'paypal_account') {
            $email = $this->metadata['email'] ?? '';

            return "PayPal - $email";
        }

        if ($this->type === 'bank_account') {
            $lastFour = $this->last_four ? '****' . $this->last_four : '';

            return "Bank Account $lastFour";
        }

        return ucfirst($this->gateway_type);
    }

    /**
     * Check if the payment method is expired.
     */
    public function isExpired(): bool
    {
        if ($this->type === 'card' && $this->expiry_month && $this->expiry_year) {
            $expiryDate = Carbon::createFromDate($this->expiry_year, $this->expiry_month, 1)->endOfMonth();

            return $expiryDate->isPast();
        }

        if ($this->expires_at) {
            return $this->expires_at->isPast();
        }

        return false;
    }
}
