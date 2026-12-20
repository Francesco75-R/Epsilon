<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerificationOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $prenom,
        public string $otp,
        public string $contexte = 'inscription',
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->contexte) {
            'activation' => __("Code d'activation de votre compte TogoTroc"),
            'renvoi' => __("Nouveau code de vérification TogoTroc"),
            default => __("Code de vérification de votre compte TogoTroc"),
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verification_otp',
            text: 'emails.verification_otp_text',
        );
    }
}
