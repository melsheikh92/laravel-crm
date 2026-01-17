<?php

namespace Webkul\Tenant\Mails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Subscription Expired Email Notification
 *
 * Sent to tenants when their subscription expires.
 */
class SubscriptionExpiredMail extends Mailable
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
     * Create a new message instance.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @return void
     */
    public function __construct($tenant, $subscription)
    {
        $this->tenant = $tenant;
        $this->subscription = $subscription;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $companyName = $this->tenant->name ?? 'Our CRM';

        return $this->subject(__('tenant::app.emails.subscription-expired.subject', ['company' => $companyName]))
            ->view('tenant::emails.subscription-expired')
            ->with([
                'tenant' => $this->tenant,
                'subscription' => $this->subscription,
                'companyName' => $companyName,
            ]);
    }
}
