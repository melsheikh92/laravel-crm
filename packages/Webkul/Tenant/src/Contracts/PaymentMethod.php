<?php

namespace Webkul\Tenant\Contracts;

interface PaymentMethod
{
    /**
     * Get the tenant that owns the payment method.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function tenant();

    /**
     * Get the invoices associated with the payment method.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function invoices();

    /**
     * Scope a query to only include default payment methods.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeDefault($query);

    /**
     * Scope a query to only include payment methods for a specific gateway.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $gateway
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForGateway($query, string $gateway);

    /**
     * Check if the payment method is default.
     *
     * @return bool
     */
    public function isDefault(): bool;

    /**
     * Mark as the default payment method.
     *
     * @return bool
     */
    public function markAsDefault(): bool;

    /**
     * Get the display label for the payment method.
     *
     * @return string
     */
    public function getDisplayLabel(): string;

    /**
     * Check if the payment method is expired.
     *
     * @return bool
     */
    public function isExpired(): bool;
}
