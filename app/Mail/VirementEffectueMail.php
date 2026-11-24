<?php

namespace App\Mail;

use App\Models\Payout;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VirementEffectueMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Payout $payout,
        public string $vendeurName,
        public string $maskedRib
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Virement bancaire effectué • :amount FCFA', [
                'amount' => number_format((int) $this->payout->montant, 0, ',', ' '),
            ])
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.virement_effectue'
        );
    }
}
