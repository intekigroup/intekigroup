<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MonthlyDigestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $digest) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->digest['month_label'] . ' digest · ' . config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.monthly-digest', with: ['d' => $this->digest]);
    }
}
