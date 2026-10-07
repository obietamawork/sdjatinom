<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintChatAction;
use App\Enums\ComplaintChatState;
use App\Http\Requests\ComplaintChatbotFoundationRequest;
use App\Services\Ai\ConversationSessionStore;
use App\Services\Ai\Features\ComplaintChatbotFoundationService;
use Illuminate\Http\JsonResponse;

class ComplaintChatbotFoundationController extends Controller
{
    public function __invoke(
        ComplaintChatbotFoundationRequest $request,
        ComplaintChatbotFoundationService $chatbot,
        ConversationSessionStore $sessions,
    ): JsonResponse {
        $state = ComplaintChatState::tryFrom(
            $sessions->state($request->session(), 'complaint', ComplaintChatState::Welcome->value),
        ) ?? ComplaintChatState::Welcome;
        $action = $request->validated('action')
            ? ComplaintChatAction::from($request->validated('action'))
            : null;
        $message = $request->validated('message');
        $response = $chatbot->respond(
            state: $state,
            action: $action,
            message: $message,
            sessionHash: hash('sha256', $request->session()->getId()),
        );

        if ($action === ComplaintChatAction::Restart) {
            $sessions->reset($request->session(), 'complaint', $response->state);
        } else {
            $sessions->record(
                $request->session(),
                'complaint',
                $response->state,
                $message ?? $action?->label() ?? '',
                $response->answer,
            );
        }

        return response()->json($response->toArray());
    }
}
