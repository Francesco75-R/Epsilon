<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VirementEnCoursMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $vendeurName,
        public string $buyerName,
        public string $reference,
        public int $montant,
        public bool $hasRib,
        public ?string $maskedRib,
        public string $mesInfosUrl
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->hasRib
                ? __('Virement en cours de traitement • :ref', ['ref' => $this->reference])
                : __('Fonds disponibles — Ajoutez votre RIB • :ref', ['ref' => $this->reference])
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.virement_en_cours'
        );
    }
}
