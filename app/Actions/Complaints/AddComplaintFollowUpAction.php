<?php

namespace App\Actions\Complaints;

use App\Models\ComplaintFollowUp;
use App\Models\ComplaintTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddComplaintFollowUpAction
{
    public function execute(ComplaintTicket $ticket, string $note, User $admin): ComplaintFollowUp
    {
        return DB::transaction(fn () => $ticket->followUps()->create([
            'note' => $note,
            'created_by' => $admin->getKey(),
        ]));
    }
}
