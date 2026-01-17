<?php

namespace Webkul\Tenant\Mails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Subscription Renewed Email Notification
 *
 * Sent to tenants when their subscription is successfully renewed.
 */
class SubscriptionRenewedMail extends Mailable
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
     * Next billing date.
     *
     * @var \Carbon\Carbon
     */
    public $nextBillingDate;

    /**
     * Create a new message instance.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @param  \Carbon\Carbon  $nextBillingDate
     * @return void
     */
    public function __construct($tenant, $subscription, $nextBillingDate)
    {
        $this->tenant = $tenant;
        $this->subscription = $subscription;
        $this->nextBillingDate = $nextBillingDate;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $companyName = $this->tenant->name ?? 'Our CRM';
        $planName = $this->subscription->plan->name ?? 'Subscription Plan';

        return $this->subject(__('tenant::app.emails.subscription-renewed.subject', [
            'company' => $companyName,
            'plan' => $planName,
        ]))
            ->view('tenant::emails.subscription-renewed')
            ->with([
                'tenant' => $this->tenant,
                'subscription' => $this->subscription,
                'nextBillingDate' => $this->nextBillingDate,
                'companyName' => $companyName,
                'planName' => $planName,
            ]);
    }
}
