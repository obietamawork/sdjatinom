<?php

namespace App\Services\Ai\StateMachines;

use App\Enums\PpdbChatAction;
use App\Enums\PpdbChatState;
use Illuminate\Validation\ValidationException;

class PpdbChatStateMachine
{
    public function transition(PpdbChatState $state, PpdbChatAction $action): PpdbChatState
    {
        if (! in_array($action, $this->allowedActions($state), true)) {
            throw ValidationException::withMessages([
                'action' => 'Aksi tidak tersedia pada tahap percakapan saat ini.',
            ]);
        }

        return match ($action) {
            PpdbChatAction::ViewRequirements,
            PpdbChatAction::ViewSchedule,
            PpdbChatAction::ExplainProcess,
            PpdbChatAction::ContactSchool => PpdbChatState::Information,
            PpdbChatAction::CheckDocuments => PpdbChatState::ReadyToRegister,
            PpdbChatAction::OpenForm => PpdbChatState::RedirectToForm,
            PpdbChatAction::Finish => PpdbChatState::Completed,
            PpdbChatAction::Cancel => PpdbChatState::Cancelled,
            PpdbChatAction::Restart => PpdbChatState::Welcome,
        };
    }

    /** @return array<int, PpdbChatAction> */
    public function allowedActions(PpdbChatState $state): array
    {
        return match ($state) {
            PpdbChatState::Welcome,
            PpdbChatState::Information,
            PpdbChatState::ReadyToRegister => [
                PpdbChatAction::ViewRequirements,
                PpdbChatAction::ViewSchedule,
                PpdbChatAction::ExplainProcess,
                PpdbChatAction::OpenForm,
                PpdbChatAction::CheckDocuments,
                PpdbChatAction::ContactSchool,
                PpdbChatAction::Cancel,
            ],
            PpdbChatState::RedirectToForm => [
                PpdbChatAction::Finish,
                PpdbChatAction::Restart,
                PpdbChatAction::Cancel,
            ],
            PpdbChatState::Completed,
            PpdbChatState::Cancelled => [PpdbChatAction::Restart],
        };
    }
}
