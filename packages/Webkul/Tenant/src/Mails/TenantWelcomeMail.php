<?php

namespace Webkul\Tenant\Mails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Models\Tenant;
use Webkul\User\Models\User;

class TenantWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The tenant instance.
     *
     * @var \Webkul\Tenant\Models\Tenant
     */
    public $tenant;

    /**
     * The admin user instance.
     *
     * @var \Webkul\User\Models\User
     */
    public $admin;

    /**
     * The subscription plan instance.
     *
     * @var \Webkul\Tenant\Models\SubscriptionPlan
     */
    public $plan;

    /**
     * The login URL for the tenant.
     *
     * @var string
     */
    public $loginUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(Tenant $tenant, User $admin, SubscriptionPlan $plan)
    {
        $this->tenant = $tenant;
        $this->admin = $admin;
        $this->plan = $plan;
        $this->loginUrl = $tenant->getUrl() . route('login', [], false);
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $subject = trans('tenant::app.emails.welcome.subject', [
            'company' => $this->tenant->name,
        ]);

        return $this->view('tenant::emails.welcome')
            ->subject($subject)
            ->with([
                'tenant' => $this->tenant,
                'admin' => $this->admin,
                'plan' => $this->plan,
                'loginUrl' => $this->loginUrl,
            ]);
    }
}
