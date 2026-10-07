<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class PpdbStatusUpdated extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $registrationNumber,
        public readonly string $statusLabel,
        public readonly string $trackingUrl,
        public readonly int $historyId,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pembaruan Status PPDB');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.ppdb.status-updated');
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'Resend-Idempotency-Key' => 'ppdb-status/'.$this->registrationNumber.'/'.$this->historyId,
        ]);
    }
}
