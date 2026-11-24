<?php

namespace App\Mail;

use App\Models\Commande;
use App\Models\SousCommande;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LienValidationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Commande $commande,
        public SousCommande $sousCommande,
        public string $vendeurName,
        public string $buyerName,
        public string $validationUrl
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Nouvelle vente à livrer • :ref', ['ref' => $this->commande->reference])
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.vendeur_validation_lien'
        );
    }
}
