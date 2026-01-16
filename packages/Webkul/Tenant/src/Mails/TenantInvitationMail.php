<?php

namespace Webkul\Tenant\Mails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TenantInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public $invitation,
        public $acceptUrl
    ) {}

    /**
     * Build the message.
     */
    public function build()
    {
        $tenant = $this->invitation->tenant;

        return $this
            ->from(config('mail.from.address'), config('mail.from.name'))
            ->to($this->invitation->email)
            ->subject(trans('tenant::app.emails.invitation.subject', [
                'company' => $tenant->name,
            ]))
            ->view('tenant::emails.invitation', [
                'invitation' => $this->invitation,
                'tenant'     => $tenant,
                'acceptUrl'  => $this->acceptUrl,
            ]);
    }
}
