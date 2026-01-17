<?php

namespace Webkul\Tenant\Mails;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TenantReactivationMail extends Mailable
{
    use SerializesModels;

    /**
     * Create a new message instance.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @return void
     */
    public function __construct(
        public $tenant
    ) {}

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this
            ->subject(__('tenant::app.emails.tenant-reactivated.subject', [
                'company' => $this->tenant->name
            ]))
            ->view('tenant::emails.tenant-reactivated')
            ->with([
                'tenant' => $this->tenant,
                'loginUrl' => $this->tenant->getUrl() . '/login',
                'supportEmail' => config('mail.from.address'),
            ]);
    }
}
