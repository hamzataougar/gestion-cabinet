<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvitationMail extends Mailable
{
    use Queueable;

    public function __construct(public string $cabinetName, public string $inviterName, public string $roleLabel, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Invitation à rejoindre {$this->cabinetName} sur Tabib Pro");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invitation');
    }
}
