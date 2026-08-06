<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContentAssistantRequest;
use App\Services\Ai\Features\ContentAssistantService;
use Illuminate\Http\JsonResponse;

class AiContentAssistantController extends Controller
{
    public function __invoke(ContentAssistantRequest $request, ContentAssistantService $assistant): JsonResponse
    {
        $validated = $request->validated();

        return response()->json($assistant->assist(
            action: (string) $validated['action'],
            text: (string) $validated['text'],
            sessionHash: hash('sha256', $request->session()->getId()),
        ));
    }
}
