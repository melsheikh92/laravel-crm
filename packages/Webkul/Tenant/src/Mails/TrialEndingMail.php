<?php

namespace Webkul\Tenant\Mails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Trial Ending Email Notification
 *
 * Sent to tenants when their trial period is about to end.
 */
class TrialEndingMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The tenant instance.
     *
     * @var \Webkul\Tenant\Models\Tenant
     */
    public $tenant;

    /**
     * Days remaining in trial.
     *
     * @var int
     */
    public $daysRemaining;

    /**
     * Trial end date.
     *
     * @var \Carbon\Carbon
     */
    public $trialEndDate;

    /**
     * Create a new message instance.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  int  $daysRemaining
     * @param  \Carbon\Carbon  $trialEndDate
     * @return void
     */
    public function __construct($tenant, $daysRemaining, $trialEndDate)
    {
        $this->tenant = $tenant;
        $this->daysRemaining = $daysRemaining;
        $this->trialEndDate = $trialEndDate;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $companyName = $this->tenant->name ?? 'Our CRM';

        return $this->subject(__('tenant::app.emails.trial-ending.subject', ['company' => $companyName]))
            ->view('tenant::emails.trial-ending')
            ->with([
                'tenant' => $this->tenant,
                'daysRemaining' => $this->daysRemaining,
                'trialEndDate' => $this->trialEndDate,
                'companyName' => $companyName,
            ]);
    }
}
