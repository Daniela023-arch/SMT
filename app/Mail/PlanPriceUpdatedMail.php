<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PlanPriceUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $tenantName,
        public string $planName,
        public string $newPrice,
        public string $currency,
        public string $periodicity,
        public ?string $paidUntil,
        public string $contactUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Actualización del precio de tu plan | MULTIVERSE');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.plan-price-updated');
    }
}
