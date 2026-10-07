<?php

namespace App\Actions\Complaints;

use App\Enums\ComplaintStatus;
use App\Models\ComplaintTicket;
use App\Services\Complaints\ComplaintAttachmentStorage;
use App\Services\PublicTracking\TrackingTokenService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class SubmitComplaintAction
{
    public function __construct(
        private readonly ComplaintAttachmentStorage $storage,
        private readonly TrackingTokenService $trackingTokens,
    ) {}

    /** @param array<string, mixed> $data */
    public function execute(array $data, string $trackingToken): ComplaintTicket
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($data, $trackingToken, &$storedPath) {
                $isAnonymous = (bool) $data['is_anonymous'];
                $ticket = ComplaintTicket::query()->create([
                    'submission_type' => $data['submission_type'],
                    'is_anonymous' => $isAnonymous,
                    'name' => $isAnonymous ? null : ($data['name'] ?? null),
                    'contact' => $isAnonymous ? null : ($data['contact'] ?? null),
                    'category' => $data['category'],
                    'title' => $data['title'],
                    'chronology' => $data['chronology'],
                    'status' => ComplaintStatus::Received,
                    'submitted_at' => now(),
                ]);

                $ticket->update([
                    'ticket_number' => sprintf('ADU-%s-%06d', now()->format('Y'), $ticket->getKey()),
                    'tracking_token_hash' => $this->trackingTokens->hash($trackingToken),
                ]);

                if (($data['attachment'] ?? null) instanceof UploadedFile) {
                    $metadata = $this->storage->store($data['attachment'], $ticket);
                    $storedPath = $metadata['attachment_stored_path'];
                    $ticket->update($metadata);
                }

                $ticket->statusHistories()->create([
                    'from_status' => null,
                    'to_status' => ComplaintStatus::Received,
                    'note' => 'Laporan diterima melalui formulir publik.',
                ]);

                return $ticket->refresh();
            });
        } catch (Throwable $exception) {
            $this->storage->delete($storedPath);

            throw $exception;
        }
    }
}
