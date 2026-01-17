<?php

namespace Webkul\Tenant\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Webkul\Tenant\Contracts\Invoice as InvoiceContract;

class Invoice extends Model implements InvoiceContract
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'tenant_id',
        'subscription_id',
        'invoice_number',
        'currency',
        'subtotal',
        'tax_amount',
        'total',
        'status',
        'due_date',
        'paid_at',
        'notes',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'subtotal'   => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total'      => 'decimal:2',
        'due_date'   => 'datetime',
        'paid_at'    => 'datetime',
        'metadata'   => 'array',
    ];

    /**
     * Get the tenant that owns the invoice.
     */
    public function tenant()
    {
        return $this->belongsTo(TenantProxy::modelClass());
    }

    /**
     * Get the subscription for the invoice.
     */
    public function subscription()
    {
        return $this->belongsTo(TenantSubscriptionProxy::modelClass(), 'subscription_id');
    }

    /**
     * Get the items for the invoice.
     */
    public function items()
    {
        return $this->hasMany(InvoiceItemProxy::modelClass());
    }

    /**
     * Scope a query to only include draft invoices.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope a query to only include pending invoices.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include paid invoices.
     */
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    /**
     * Scope a query to only include failed invoices.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope a query to only include cancelled invoices.
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    /**
     * Scope a query to only include overdue invoices.
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'pending')
            ->where('due_date', '<', Carbon::now());
    }

    /**
     * Check if the invoice is paid.
     */
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Check if the invoice is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if the invoice is overdue.
     */
    public function isOverdue(): bool
    {
        return $this->status === 'pending'
            && $this->due_date
            && $this->due_date->isPast();
    }

    /**
     * Check if the invoice is draft.
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Mark the invoice as paid.
     */
    public function markAsPaid(): bool
    {
        $this->status = 'paid';
        $this->paid_at = Carbon::now();

        return $this->save();
    }

    /**
     * Mark the invoice as failed.
     */
    public function markAsFailed(): bool
    {
        $this->status = 'failed';

        return $this->save();
    }

    /**
     * Mark the invoice as cancelled.
     */
    public function markAsCancelled(): bool
    {
        $this->status = 'cancelled';

        return $this->save();
    }

    /**
     * Get the total amount formatted.
     */
    public function getFormattedTotal(): string
    {
        return number_format($this->total, 2);
    }

    /**
     * Get the subtotal amount formatted.
     */
    public function getFormattedSubtotal(): string
    {
        return number_format($this->subtotal, 2);
    }

    /**
     * Get the tax amount formatted.
     */
    public function getFormattedTaxAmount(): string
    {
        return number_format($this->tax_amount, 2);
    }

    /**
     * Calculate totals from items.
     */
    public function calculateTotals(): void
    {
        $this->subtotal = $this->items->sum('total');
        $this->tax_amount = $this->items->sum('tax');
        $this->total = $this->subtotal + $this->tax_amount;
    }
}
