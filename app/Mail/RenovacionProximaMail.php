<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RenovacionProximaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $negocio,
        public string $plan,
        public string $fechaCobro,
        public string $periodicidad,
        public string $urlSuscripcion,
        public string $correoContacto,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Aviso de renovación de tu suscripción | MULTIVERSE');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.renovacion-proxima');
    }
}
