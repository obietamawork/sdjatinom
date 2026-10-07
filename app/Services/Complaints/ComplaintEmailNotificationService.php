<?php

namespace App\Services\Complaints;

use App\Mail\ComplaintStatusUpdated;
use App\Mail\ComplaintSubmissionReceived;
use App\Models\ComplaintTicket;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ComplaintEmailNotificationService
{
    public function sendSubmissionReceived(ComplaintTicket $ticket, string $trackingToken): bool
    {
        if (! $this->hasValidRecipient($ticket)) {
            return false;
        }

        return $this->sendSafely($ticket, 'submission_received', function () use ($ticket, $trackingToken) {
            Mail::to($ticket->contact)->send(new ComplaintSubmissionReceived(
                ticketNumber: (string) $ticket->ticket_number,
                trackingToken: $trackingToken,
                trackingUrl: route('complaints.tracking'),
            ));
        });
    }

    public function sendStatusUpdated(ComplaintTicket $ticket): bool
    {
        if (! $this->hasValidRecipient($ticket)) {
            return false;
        }

        $historyId = (int) $ticket->statusHistories()->latest('id')->value('id');

        return $this->sendSafely($ticket, 'status_updated', function () use ($ticket, $historyId) {
            Mail::to($ticket->contact)->send(new ComplaintStatusUpdated(
                ticketNumber: (string) $ticket->ticket_number,
                statusLabel: $ticket->status->label(),
                trackingUrl: route('complaints.tracking'),
                historyId: $historyId,
            ));
        });
    }

    private function hasValidRecipient(ComplaintTicket $ticket): bool
    {
        return ! $ticket->is_anonymous
            && filter_var($ticket->contact, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function sendSafely(ComplaintTicket $ticket, string $notification, callable $send): bool
    {
        try {
            $send();

            return true;
        } catch (Throwable $exception) {
            Log::warning('Notifikasi email pengaduan gagal dikirim.', [
                'ticket_id' => $ticket->getKey(),
                'notification' => $notification,
                'exception' => $exception::class,
            ]);

            return false;
        }
    }
}
