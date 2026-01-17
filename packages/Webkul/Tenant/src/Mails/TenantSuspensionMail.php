<?php

namespace Webkul\Tenant\Mails;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TenantSuspensionMail extends Mailable
{
    use SerializesModels;

    /**
     * Create a new message instance.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  string  $reason
     * @return void
     */
    public function __construct(
        public $tenant,
        public $reason = 'Account suspended due to policy violation or administrative action.'
    ) {}

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this
            ->subject(__('tenant::app.emails.tenant-suspended.subject', [
                'company' => $this->tenant->name
            ]))
            ->view('tenant::emails.tenant-suspended')
            ->with([
                'tenant' => $this->tenant,
                'reason' => $this->reason,
                'retentionDays' => config('tenant.retention.suspended_days'),
                'supportEmail' => config('mail.from.address'),
            ]);
    }
}
