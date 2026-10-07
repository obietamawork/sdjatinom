<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class PpdbSubmissionReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $registrationNumber,
        public readonly string $trackingToken,
        public readonly string $trackingUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pendaftaran PPDB Berhasil Diterima');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.ppdb.submission-received');
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'Resend-Idempotency-Key' => 'ppdb-submission/'.$this->registrationNumber,
        ]);
    }
}
