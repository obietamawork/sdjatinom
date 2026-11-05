<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicSchoolChatbotRequest;
use App\Services\Ai\Features\SchoolChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class PublicSchoolChatbotController extends Controller
{
    private const HISTORY_KEY = 'school_chatbot.history';

    public function __invoke(PublicSchoolChatbotRequest $request, SchoolChatbotService $chatbot): JsonResponse
    {
        $session = $request->session();
        $question = (string) $request->validated('question');
        $history = $session->get(self::HISTORY_KEY, []);

        $result = $chatbot->answer(
            question: $question,
            sessionHash: hash('sha256', $session->getId()),
            history: $history,
        );

        // Short, redacted memory so follow-up questions keep their context.
        $history[] = ['role' => 'user', 'content' => $chatbot->forProvider($question)];
        $history[] = ['role' => 'assistant', 'content' => Str::limit((string) $result['answer'], 600, '')];
        $session->put(self::HISTORY_KEY, array_slice($history, -2 * SchoolChatbotService::MEMORY_TURNS));

        return response()->json($result);
    }
}
