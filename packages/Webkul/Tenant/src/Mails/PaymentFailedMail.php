<?php

namespace Webkul\Tenant\Mails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Payment Failed Email Notification
 *
 * Sent to tenants when a subscription payment fails.
 */
class PaymentFailedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The tenant instance.
     *
     * @var \Webkul\Tenant\Models\Tenant
     */
    public $tenant;

    /**
     * The subscription instance.
     *
     * @var \Webkul\Tenant\Models\TenantSubscription
     */
    public $subscription;

    /**
     * The invoice instance.
     *
     * @var \Webkul\Tenant\Models\Invoice
     */
    public $invoice;

    /**
     * Grace period end date.
     *
     * @var \Carbon\Carbon
     */
    public $gracePeriodEndsAt;

    /**
     * Create a new message instance.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @param  \Webkul\Tenant\Models\Invoice  $invoice
     * @param  \Carbon\Carbon  $gracePeriodEndsAt
     * @return void
     */
    public function __construct($tenant, $subscription, $invoice, $gracePeriodEndsAt)
    {
        $this->tenant = $tenant;
        $this->subscription = $subscription;
        $this->invoice = $invoice;
        $this->gracePeriodEndsAt = $gracePeriodEndsAt;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $companyName = $this->tenant->name ?? 'Our CRM';

        return $this->subject(__('tenant::app.emails.payment-failed.subject', ['company' => $companyName]))
            ->view('tenant::emails.payment-failed')
            ->with([
                'tenant' => $this->tenant,
                'subscription' => $this->subscription,
                'invoice' => $this->invoice,
                'gracePeriodEndsAt' => $this->gracePeriodEndsAt,
                'companyName' => $companyName,
            ]);
    }
}
