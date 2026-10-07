<?php

namespace App\Http\Controllers;

use App\Enums\PpdbChatAction;
use App\Enums\PpdbChatState;
use App\Http\Requests\PpdbChatbotFoundationRequest;
use App\Services\Ai\ConversationSessionStore;
use App\Services\Ai\Features\PpdbChatbotFoundationService;
use Illuminate\Http\JsonResponse;

class PpdbChatbotFoundationController extends Controller
{
    public function __invoke(
        PpdbChatbotFoundationRequest $request,
        PpdbChatbotFoundationService $chatbot,
        ConversationSessionStore $sessions,
    ): JsonResponse {
        $state = PpdbChatState::tryFrom(
            $sessions->state($request->session(), 'ppdb', PpdbChatState::Welcome->value),
        ) ?? PpdbChatState::Welcome;
        $action = $request->validated('action')
            ? PpdbChatAction::from($request->validated('action'))
            : null;
        $message = $request->validated('message');
        $response = $chatbot->respond(
            state: $state,
            action: $action,
            message: $message,
            sessionHash: hash('sha256', $request->session()->getId()),
        );

        if ($action === PpdbChatAction::Restart) {
            $sessions->reset($request->session(), 'ppdb', $response->state);
        } else {
            $sessions->record(
                $request->session(),
                'ppdb',
                $response->state,
                $message ?? $action?->label() ?? '',
                $response->answer,
            );
        }

        return response()->json($response->toArray());
    }
}
