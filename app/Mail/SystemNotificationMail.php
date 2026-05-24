<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class SystemNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $mailSubject,
        public readonly string $bodyText,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        $html = nl2br(e($this->bodyText));
        if (Str::length(trim(strip_tags($this->bodyText))) === 0) {
            $html = '<p>'.e($this->mailSubject).'</p>';
        }

        return new Content(htmlString: '<div style="font-family:sans-serif;line-height:1.5">'.$html.'</div>');
    }
}
