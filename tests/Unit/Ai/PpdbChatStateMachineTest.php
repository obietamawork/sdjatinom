<?php

namespace Tests\Unit\Ai;

use App\Enums\PpdbChatAction;
use App\Enums\PpdbChatState;
use App\Services\Ai\StateMachines\PpdbChatStateMachine;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PpdbChatStateMachineTest extends TestCase
{
    public function test_expected_ppdb_transitions_are_available(): void
    {
        $machine = new PpdbChatStateMachine;

        $this->assertSame(
            PpdbChatState::Information,
            $machine->transition(PpdbChatState::Welcome, PpdbChatAction::ViewRequirements),
        );
        $this->assertSame(
            PpdbChatState::ReadyToRegister,
            $machine->transition(PpdbChatState::Information, PpdbChatAction::CheckDocuments),
        );
        $this->assertSame(
            PpdbChatState::RedirectToForm,
            $machine->transition(PpdbChatState::ReadyToRegister, PpdbChatAction::OpenForm),
        );
        $this->assertSame(
            PpdbChatState::Completed,
            $machine->transition(PpdbChatState::RedirectToForm, PpdbChatAction::Finish),
        );
    }

    public function test_terminal_ppdb_state_rejects_unavailable_action(): void
    {
        $this->expectException(ValidationException::class);

        (new PpdbChatStateMachine)->transition(
            PpdbChatState::Completed,
            PpdbChatAction::OpenForm,
        );
    }
}
