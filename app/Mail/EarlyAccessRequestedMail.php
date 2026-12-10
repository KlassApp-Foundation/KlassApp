<?php

namespace App\Mail;

use App\Models\EarlyAccessRequest;
use App\Support\MailSender;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the team inbox about a new early access request, with the same details
 * the platform list shows. Not sent for spam-trap hits or demo-school addresses.
 */
class EarlyAccessRequestedMail extends Mailable
{
    use Queueable, SerializesModels;

    public const TO = 'connect@klassapp.xyz';

    public function __construct(
        public EarlyAccessRequest $earlyAccess,
        public bool $existingAccount,
    ) {}

    public function build()
    {
        [$address, $name] = MailSender::resolve();

        return $this->from($address, $name)
            ->replyTo($this->earlyAccess->email, $this->earlyAccess->contact_name)
            ->subject('Early access request: '.$this->earlyAccess->school_name)
            ->view('emails.early-access-requested', [
                'row' => $this->earlyAccess,
                'existingAccount' => $this->existingAccount,
                'listUrl' => route('platform.early-access.index'),
            ]);
    }
}
