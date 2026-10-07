<?php

namespace App\Actions\Complaints;

use App\Enums\ComplaintStatus;
use App\Models\ComplaintTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateComplaintStatusAction
{
    public function execute(ComplaintTicket $ticket, ComplaintStatus $status, ?string $note, User $admin): ComplaintTicket
    {
        return DB::transaction(function () use ($ticket, $status, $note, $admin) {
            $locked = ComplaintTicket::query()->lockForUpdate()->findOrFail($ticket->getKey());
            $fromStatus = $locked->status;

            if (! $fromStatus->canTransitionTo($status)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status tersebut tidak diizinkan.',
                ]);
            }

            $locked->update(['status' => $status]);
            $locked->statusHistories()->create([
                'from_status' => $fromStatus,
                'to_status' => $status,
                'note' => $note,
                'changed_by' => $admin->getKey(),
            ]);

            return $locked->refresh();
        });
    }
}
