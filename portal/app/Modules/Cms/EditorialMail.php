<?php

namespace App\Modules\Cms;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class EditorialMail extends Mailable
{
    use Queueable;

    public function __construct(public string $heading, public array $contents, public string $template,
        public ?string $cancel = null, public ?string $preferences = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading.' · '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.editorial', text: 'mail.editorial-text');
    }
}
