<?php

namespace Modules\School\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** 6-digit code that verifies the administrator's email before a school is created. */
class SchoolVerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $code, public int $minutes, public string $name = 'there') {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->code} is your school verification code");
    }

    public function content(): Content
    {
        return new Content(view: 'school::emails.verification-code');
    }
}
