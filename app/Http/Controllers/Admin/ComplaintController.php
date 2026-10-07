<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Complaints\AddComplaintFollowUpAction;
use App\Actions\Complaints\UpdateComplaintStatusAction;
use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Enums\ComplaintSubmissionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterComplaintRequest;
use App\Http\Requests\Admin\StoreComplaintFollowUpRequest;
use App\Http\Requests\Admin\UpdateComplaintStatusRequest;
use App\Models\ComplaintTicket;
use App\Services\Complaints\ComplaintAttachmentStorage;
use App\Services\Complaints\ComplaintEmailNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplaintController extends Controller
{
    public function index(FilterComplaintRequest $request): View
    {
        $filters = $request->validated();
        $tickets = ComplaintTicket::query()
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['submission_type'] ?? null, fn ($query, $type) => $query->where('submission_type', $type))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->latest('submitted_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.complaints.index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'statuses' => ComplaintStatus::cases(),
            'submissionTypes' => ComplaintSubmissionType::cases(),
            'categories' => ComplaintCategory::cases(),
        ]);
    }

    public function show(ComplaintTicket $ticket): View
    {
        $ticket->load(['statusHistories.changedBy', 'followUps.createdBy']);

        return view('admin.complaints.show', [
            'ticket' => $ticket,
            'transitions' => $ticket->status->allowedAdminTransitions(),
        ]);
    }

    public function updateStatus(
        UpdateComplaintStatusRequest $request,
        ComplaintTicket $ticket,
        UpdateComplaintStatusAction $action,
        ComplaintEmailNotificationService $emailNotifications,
    ): RedirectResponse {
        $ticket = $action->execute($ticket, $request->status(), $request->validated('note'), $request->user());
        $emailNotifications->sendStatusUpdated($ticket);

        return back()->with('success', 'Status laporan berhasil diperbarui.');
    }

    public function storeFollowUp(
        StoreComplaintFollowUpRequest $request,
        ComplaintTicket $ticket,
        AddComplaintFollowUpAction $action,
    ): RedirectResponse {
        $action->execute($ticket, $request->validated('note'), $request->user());

        return back()->with('success', 'Catatan tindak lanjut berhasil ditambahkan.');
    }

    public function downloadAttachment(
        ComplaintTicket $ticket,
        ComplaintAttachmentStorage $storage,
    ): StreamedResponse {
        abort_unless($ticket->hasAttachment(), 404);
        abort_unless(Storage::disk($storage->disk())->exists($ticket->attachment_stored_path), 404);

        return Storage::disk($storage->disk())->download(
            $ticket->attachment_stored_path,
            $ticket->attachment_original_name,
            [
                'Content-Type' => $ticket->attachment_mime_type,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
        );
    }
}
