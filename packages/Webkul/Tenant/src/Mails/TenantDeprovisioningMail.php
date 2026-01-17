<?php

namespace Webkul\Tenant\Mails;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TenantDeprovisioningMail extends Mailable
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
        public $reason = 'Account deleted due to policy violation or administrative action.'
    ) {}

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this
            ->subject(__('tenant::app.emails.tenant-deprovisioned.subject', [
                'company' => $this->tenant->name
            ]))
            ->view('tenant::emails.tenant-deprovisioned')
            ->with([
                'tenant' => $this->tenant,
                'reason' => $this->reason,
                'retentionDays' => config('tenant.retention.soft_delete_days'),
                'deletionDate' => $this->tenant->deleted_at
                    ? $this->tenant->deleted_at->addDays(config('tenant.retention.soft_delete_days'))
                    : null,
                'supportEmail' => config('mail.from.address'),
            ]);
    }
}
