<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class RoutedMessageMail extends Mailable
{
    /**
     * @param  list<string>  $categoryTags
     */
    public function __construct(
        public readonly string $departmentAddress,
        public readonly string $emailSubject,
        public readonly string $replyToAddress,
        public readonly string $bodyText,
        public readonly array $categoryTags,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            to: [new Address($this->departmentAddress)],
            replyTo: [new Address($this->replyToAddress)],
            subject: $this->emailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.routed-message',
            with: ['bodyText' => $this->bodyText],
        );
    }

    public function headers(): Headers
    {
        return new Headers(
            text: [
                'X-Tags' => implode(', ', $this->categoryTags),
            ],
        );
    }
}
