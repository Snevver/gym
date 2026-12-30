<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InviteMail extends Mailable
{
    protected const TEXT = [
        'en' => [
            'subject' => 'Your gym account is ready',
            'heading' => 'Your gym account is ready',
            'body' => 'An account was made for you to track your gym days, exercises and weights. Choose a password to start. The link works for 7 days.',
            'button' => 'Choose password',
            'fallback' => 'Button not working? Open this link:',
        ],
        'nl' => [
            'subject' => 'Je gym-account staat klaar',
            'heading' => 'Je gym-account staat klaar',
            'body' => 'Er is een account voor je gemaakt om je gymdagen, oefeningen en gewichten bij te houden. Kies een wachtwoord om te beginnen. De link werkt 7 dagen.',
            'button' => 'Wachtwoord kiezen',
            'fallback' => 'Werkt de knop niet? Open deze link:',
        ],
    ];

    public function __construct(public string $url, public string $language = 'en') {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: self::TEXT[$this->language]['subject']);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.link', with: ['lang' => $this->language] + self::TEXT[$this->language]);
    }
}
