<?php

namespace App\Services\Ppdb;

use App\Mail\PpdbStatusUpdated;
use App\Mail\PpdbSubmissionReceived;
use App\Models\PpdbApplicant;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PpdbEmailNotificationService
{
    public function sendSubmissionReceived(PpdbApplicant $applicant, string $trackingToken): bool
    {
        if (! $this->hasValidRecipient($applicant)) {
            return false;
        }

        return $this->sendSafely($applicant, 'submission_received', function () use ($applicant, $trackingToken) {
            Mail::to($applicant->guardian_email)->send(new PpdbSubmissionReceived(
                registrationNumber: (string) $applicant->registration_number,
                trackingToken: $trackingToken,
                trackingUrl: route('ppdb.tracking'),
            ));
        });
    }

    public function sendStatusUpdated(PpdbApplicant $applicant): bool
    {
        if (! $this->hasValidRecipient($applicant)) {
            return false;
        }

        $historyId = (int) $applicant->statusHistories()->latest('id')->value('id');

        return $this->sendSafely($applicant, 'status_updated', function () use ($applicant, $historyId) {
            Mail::to($applicant->guardian_email)->send(new PpdbStatusUpdated(
                registrationNumber: (string) $applicant->registration_number,
                statusLabel: $applicant->status->label(),
                trackingUrl: route('ppdb.tracking'),
                historyId: $historyId,
            ));
        });
    }

    private function hasValidRecipient(PpdbApplicant $applicant): bool
    {
        return filter_var($applicant->guardian_email, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function sendSafely(PpdbApplicant $applicant, string $notification, callable $send): bool
    {
        try {
            $send();

            return true;
        } catch (Throwable $exception) {
            Log::warning('Notifikasi email PPDB gagal dikirim.', [
                'applicant_id' => $applicant->getKey(),
                'notification' => $notification,
                'exception' => $exception::class,
            ]);

            return false;
        }
    }
}
