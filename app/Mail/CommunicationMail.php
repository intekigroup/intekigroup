<?php

namespace App\Mail;

use App\Models\CommunicationMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CommunicationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CommunicationMessage $message) {}

    public function envelope(): Envelope
    {
        $brand = $this->message->brand;
        return new Envelope(
            subject: $this->message->subject ?: ('Message from ' . ($brand?->name ?? config('app.name'))),
            from: $brand?->email ? new Address($brand->email, $brand->name) : null,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.communication',
            with: [
                'body'      => $this->message->body,
                'brandName' => $this->message->brand?->name ?? config('app.name'),
            ],
        );
    }
}
