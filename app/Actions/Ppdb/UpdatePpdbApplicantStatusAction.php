<?php

namespace App\Actions\Ppdb;

use App\Enums\PpdbApplicantStatus;
use App\Models\PpdbApplicant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdatePpdbApplicantStatusAction
{
    public function execute(PpdbApplicant $applicant, PpdbApplicantStatus $status, ?string $note, User $admin): PpdbApplicant
    {
        return DB::transaction(function () use ($applicant, $status, $note, $admin) {
            $locked = PpdbApplicant::query()->lockForUpdate()->findOrFail($applicant->getKey());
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
