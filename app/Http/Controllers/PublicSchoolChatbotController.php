<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicSchoolChatbotRequest;
use App\Services\Ai\Features\SchoolChatbotService;
use Illuminate\Http\JsonResponse;

class PublicSchoolChatbotController extends Controller
{
    public function __invoke(PublicSchoolChatbotRequest $request, SchoolChatbotService $chatbot): JsonResponse
    {
        $sessionHash = hash('sha256', $request->session()->getId());

        return response()->json($chatbot->answer(
            question: (string) $request->validated('question'),
            sessionHash: $sessionHash,
        ));
    }
}
