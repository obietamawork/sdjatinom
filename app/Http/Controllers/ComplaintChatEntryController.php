<?php

namespace App\Http\Controllers;

use App\Actions\Complaints\SubmitComplaintAction;
use App\Enums\ComplaintChatEntryAction;
use App\Enums\ComplaintChatEntryState;
use App\Http\Requests\ComplaintChatEntryRequest;
use App\Services\Ai\Features\ComplaintChatEntryService;
use App\Services\Complaints\ComplaintEmailNotificationService;
use App\Services\PublicTracking\TrackingTokenService;
use Illuminate\Http\JsonResponse;

class ComplaintChatEntryController extends Controller
{
    public function __invoke(
        ComplaintChatEntryRequest $request,
        ComplaintChatEntryService $chat,
        SubmitComplaintAction $submit,
        TrackingTokenService $trackingTokens,
        ComplaintEmailNotificationService $emailNotifications,
    ): JsonResponse {
        $session = $request->session();
        $stored = (array) $session->get('complaint_entry', []);
        $state = ComplaintChatEntryState::tryFrom((string) ($stored['state'] ?? ComplaintChatEntryState::Welcome->value))
            ?? ComplaintChatEntryState::Welcome;
        $data = (array) ($stored['data'] ?? []);
        $action = $request->validated('action') ? ComplaintChatEntryAction::from($request->validated('action')) : null;
        $result = $chat->respond($state, $data, $action, $request->validated('message'));

        if ($result->confirmed) {
            $trackingToken = $trackingTokens->issue('ADU');
            $ticket = $submit->execute($result->data, $trackingToken);
            $session->regenerate();
            $session->put([
                'complaints.submitted_id' => $ticket->getKey(),
                'complaints.submitted_tracking_token' => $trackingToken,
            ]);
            $emailNotifications->sendSubmissionReceived($ticket, $trackingToken);
            $session->forget('complaint_entry');
        } elseif ($result->clear) {
            $session->forget('complaint_entry');
        } else {
            $session->put('complaint_entry', [
                'state' => $result->response->state,
                'data' => $result->data,
            ]);
        }

        return response()->json($result->response->toArray());
    }
}
