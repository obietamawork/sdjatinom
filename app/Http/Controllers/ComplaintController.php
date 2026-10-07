<?php

namespace App\Http\Controllers;

use App\Actions\Complaints\SubmitComplaintAction;
use App\Enums\ComplaintCategory;
use App\Enums\ComplaintSubmissionType;
use App\Http\Requests\Public\StoreComplaintRequest;
use App\Http\Requests\Public\TrackComplaintRequest;
use App\Models\ComplaintTicket;
use App\Services\Complaints\ComplaintEmailNotificationService;
use App\Services\PublicTracking\TrackingTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(): View
    {
        return view('complaints.index');
    }

    public function create(): View
    {
        return view('complaints.create', [
            'submissionTypes' => ComplaintSubmissionType::cases(),
            'categories' => ComplaintCategory::cases(),
        ]);
    }

    public function store(
        StoreComplaintRequest $request,
        SubmitComplaintAction $action,
        TrackingTokenService $trackingTokens,
        ComplaintEmailNotificationService $emailNotifications,
    ): RedirectResponse {
        $trackingToken = $trackingTokens->issue();
        $ticket = $action->execute($request->validated(), $trackingToken);
        $request->session()->regenerate();
        $request->session()->put([
            'complaints.submitted_id' => $ticket->getKey(),
            'complaints.submitted_tracking_token' => $trackingToken,
        ]);
        $emailNotifications->sendSubmissionReceived($ticket, $trackingToken);

        return redirect()->route('complaints.success');
    }

    public function success(): View|RedirectResponse
    {
        $ticketId = session('complaints.submitted_id');
        $ticket = $ticketId ? ComplaintTicket::query()->find($ticketId) : null;

        if ($ticket === null) {
            return redirect()->route('complaints.index');
        }

        return view('complaints.success', compact('ticket'));
    }

    public function tracking(): View
    {
        return view('complaints.tracking');
    }

    public function track(TrackComplaintRequest $request, TrackingTokenService $trackingTokens): View|RedirectResponse
    {
        $data = $request->validated();
        $ticket = ComplaintTicket::query()
            ->with(['statusHistories' => fn ($query) => $query->reorder('created_at')->oldest()])
            ->where('ticket_number', $data['ticket_number'])
            ->first();

        if ($ticket === null || ! $trackingTokens->matches($ticket->tracking_token_hash, $data['tracking_token'])) {
            return redirect()->route('complaints.tracking')
                ->withInput(['ticket_number' => $data['ticket_number']])
                ->withErrors(['tracking_token' => 'Nomor tiket atau kode tracking tidak cocok.']);
        }

        return view('complaints.track-result', compact('ticket'));
    }
}
