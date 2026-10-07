<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class ComplaintSubmissionReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $ticketNumber,
        public readonly string $trackingToken,
        public readonly string $trackingUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Laporan Berhasil Diterima');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.complaints.submission-received');
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'Resend-Idempotency-Key' => 'complaint-submission/'.$this->ticketNumber,
        ]);
    }
}
