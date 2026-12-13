<?php

namespace Modules\Shop\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Shop\Support\EmailIcons;

/** 6-digit code that verifies the owner's email before a shop is created. */
class ShopOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    private const COLOR = '#f97316'; // the shop sign-up page's colour

    public function __construct(public string $code, public int $minutes = 10, public string $name = 'there')
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->code} is your SajiloBhoj shop verification code");
    }

    public function content(): Content
    {
        return new Content(view: 'shop::emails.otp', with: [
            'c' => [
                'brand'  => self::COLOR,
                'dark'   => EmailIcons::mix(self::COLOR, .78, false), // code digits
                'tint'   => EmailIcons::mix(self::COLOR, .10),        // code box background
                'border' => EmailIcons::mix(self::COLOR, .45),        // code box border
                'line'   => EmailIcons::mix(self::COLOR, .20),        // dividers
                'page'   => EmailIcons::mix(self::COLOR, .07),        // outer background
            ],
            'icons' => [
                'logo'   => EmailIcons::brandMark(self::COLOR),
                'shield' => EmailIcons::shield(self::COLOR),
                'clock'  => EmailIcons::clock('#6b7280'),
                'heart'  => EmailIcons::heart(self::COLOR),
            ],
        ]);
    }
}
