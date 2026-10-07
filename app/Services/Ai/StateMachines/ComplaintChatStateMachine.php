<?php

namespace App\Services\Ai\StateMachines;

use App\Enums\ComplaintChatAction;
use App\Enums\ComplaintChatState;
use Illuminate\Validation\ValidationException;

class ComplaintChatStateMachine
{
    public function transition(ComplaintChatState $state, ComplaintChatAction $action): ComplaintChatState
    {
        if (! in_array($action, $this->allowedActions($state), true)) {
            throw ValidationException::withMessages([
                'action' => 'Aksi tidak tersedia pada tahap percakapan saat ini.',
            ]);
        }

        return match ($action) {
            ComplaintChatAction::ChooseAnonymous,
            ComplaintChatAction::IncludeContact => ComplaintChatState::ChooseAnonymous,
            ComplaintChatAction::ExplainProcess => ComplaintChatState::ExplainProcess,
            ComplaintChatAction::OpenForm => ComplaintChatState::RedirectToForm,
            ComplaintChatAction::Finish => ComplaintChatState::Completed,
            ComplaintChatAction::Cancel => ComplaintChatState::Cancelled,
            ComplaintChatAction::Restart => ComplaintChatState::Welcome,
        };
    }

    /** @return array<int, ComplaintChatAction> */
    public function allowedActions(ComplaintChatState $state): array
    {
        return match ($state) {
            ComplaintChatState::Welcome,
            ComplaintChatState::ChooseAnonymous,
            ComplaintChatState::ExplainProcess => [
                ComplaintChatAction::ChooseAnonymous,
                ComplaintChatAction::IncludeContact,
                ComplaintChatAction::ExplainProcess,
                ComplaintChatAction::OpenForm,
                ComplaintChatAction::Cancel,
            ],
            ComplaintChatState::RedirectToForm => [
                ComplaintChatAction::Finish,
                ComplaintChatAction::Restart,
                ComplaintChatAction::Cancel,
            ],
            ComplaintChatState::Completed,
            ComplaintChatState::Cancelled => [ComplaintChatAction::Restart],
        };
    }
}
