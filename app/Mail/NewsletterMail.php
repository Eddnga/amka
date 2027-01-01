<?php

namespace App\Mail;

use App\Models\{Newsletter, Subscriber};
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Content, Envelope, Headers};

class NewsletterMail extends Mailable
{
    /** Without a subscriber it is a test, and the unsubscribe link only shows where it will be */
    public function __construct(public Newsletter $letter, public ?Subscriber $to_ = null) {}

    public function envelope(): Envelope { return new Envelope(subject: ($this->to_ ? '' : 'Test: ') . $this->letter->subject); }

    public function content(): Content
    {
        return new Content(view: 'emails.newsletter', text: 'emails.newsletter-text', with: ['letter' => $this->letter, 'leave' => $this->leave()]);
    }

    /** Gmail and others show their own Unsubscribe button from these, which keeps newsletters out of spam */
    public function headers(): Headers
    {
        return new Headers(text: $this->to_ ? ['List-Unsubscribe' => '<' . $this->leave() . '>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'] : []);
    }

    private function leave(): string { return $this->to_ ? route('newsletter.leave', $this->to_->token) : route('home'); }
}
