<?php

namespace Webkul\Tenant\Mails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Subscription Cancelled Email Notification
 *
 * Sent to tenants when their subscription is cancelled.
 */
class SubscriptionCancelledMail extends Mailable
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
     * Access end date.
     *
     * @var \Carbon\Carbon|null
     */
    public $accessEndDate;

    /**
     * Create a new message instance.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @param  \Carbon\Carbon|null  $accessEndDate
     * @return void
     */
    public function __construct($tenant, $subscription, $accessEndDate = null)
    {
        $this->tenant = $tenant;
        $this->subscription = $subscription;
        $this->accessEndDate = $accessEndDate;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $companyName = $this->tenant->name ?? 'Our CRM';

        return $this->subject(__('tenant::app.emails.subscription-cancelled.subject', ['company' => $companyName]))
            ->view('tenant::emails.subscription-cancelled')
            ->with([
                'tenant' => $this->tenant,
                'subscription' => $this->subscription,
                'accessEndDate' => $this->accessEndDate,
                'companyName' => $companyName,
            ]);
    }
}
