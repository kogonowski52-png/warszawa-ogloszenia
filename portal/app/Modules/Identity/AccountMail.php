<?php

namespace App\Modules\Identity;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class AccountMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 8;

    public function __construct(public string $heading, public string $messageBody, public ?string $actionUrl = null, public ?string $code = null)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading.' · '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.account', text: 'mail.account-text');
    }
}
