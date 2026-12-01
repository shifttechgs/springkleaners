<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to every admin when the bank account printed on quotes and invoices changes. If someone changes it who
 * shouldn't have, the real owners find out straight away instead of when payments stop arriving.
 */
class BankingDetailsChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{label: string, old: string, new: string}>  $changes  already masked
     */
    public function __construct(
        public string $changedBy,
        public string $changedByEmail,
        public string $changedAt,
        public ?string $ip,
        public array $changes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Banking details changed on SpringKleaners Admin');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin.banking-details-changed');
    }
}
