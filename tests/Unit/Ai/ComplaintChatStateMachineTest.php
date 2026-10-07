<?php

namespace Tests\Unit\Ai;

use App\Enums\ComplaintChatAction;
use App\Enums\ComplaintChatState;
use App\Services\Ai\StateMachines\ComplaintChatStateMachine;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ComplaintChatStateMachineTest extends TestCase
{
    public function test_expected_complaint_transitions_are_available(): void
    {
        $machine = new ComplaintChatStateMachine;

        $this->assertSame(
            ComplaintChatState::ChooseAnonymous,
            $machine->transition(ComplaintChatState::Welcome, ComplaintChatAction::ChooseAnonymous),
        );
        $this->assertSame(
            ComplaintChatState::ExplainProcess,
            $machine->transition(ComplaintChatState::ChooseAnonymous, ComplaintChatAction::ExplainProcess),
        );
        $this->assertSame(
            ComplaintChatState::RedirectToForm,
            $machine->transition(ComplaintChatState::ExplainProcess, ComplaintChatAction::OpenForm),
        );
        $this->assertSame(
            ComplaintChatState::Cancelled,
            $machine->transition(ComplaintChatState::RedirectToForm, ComplaintChatAction::Cancel),
        );
    }

    public function test_terminal_complaint_state_rejects_unavailable_action(): void
    {
        $this->expectException(ValidationException::class);

        (new ComplaintChatStateMachine)->transition(
            ComplaintChatState::Cancelled,
            ComplaintChatAction::OpenForm,
        );
    }
}
