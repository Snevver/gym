<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PasswordResetMail extends Mailable
{
    public function __construct(public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Password reset request');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.link', with: [
            'lang' => 'en',
            'heading' => 'Choose a new password',
            'body' => 'Someone asked for a new password for your gym account. Not you? Then ignore this email and nothing changes.',
            'button' => 'Choose password',
            'fallback' => 'Button not working? Open this link:',
        ]);
    }
}
