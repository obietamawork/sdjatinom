<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Ppdb\UpdatePpdbApplicantStatusAction;
use App\Enums\PpdbApplicantStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PrintPpdbRecapRequest;
use App\Http\Requests\Admin\UpdatePpdbApplicantStatusRequest;
use App\Models\PpdbApplicant;
use App\Models\PpdbDocument;
use App\Models\PpdbPeriod;
use App\Services\Ppdb\PpdbDocumentStorage;
use App\Services\Ppdb\PpdbEmailNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PpdbApplicantController extends Controller
{
    public function index(PrintPpdbRecapRequest $request): View
    {
        $filters = $request->validated();
        $applicants = $this->filteredQuery($filters)
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();
        $periods = PpdbPeriod::query()->latest('starts_at')->get();
        $statuses = PpdbApplicantStatus::cases();

        return view('admin.ppdb.applicants.index', compact('applicants', 'periods', 'statuses', 'filters'));
    }

    public function show(PpdbApplicant $applicant): View
    {
        $applicant->load(['period', 'documents', 'consent', 'statusHistories.changedBy']);
        $transitions = $applicant->status->allowedAdminTransitions();

        return view('admin.ppdb.applicants.show', compact('applicant', 'transitions'));
    }

    public function updateStatus(
        UpdatePpdbApplicantStatusRequest $request,
        PpdbApplicant $applicant,
        UpdatePpdbApplicantStatusAction $action,
        PpdbEmailNotificationService $emailNotifications,
    ): RedirectResponse {
        $applicant = $action->execute($applicant, $request->status(), $request->validated('note'), $request->user());
        $emailNotifications->sendStatusUpdated($applicant);

        return back()->with('success', 'Status pendaftar berhasil diperbarui.');
    }

    public function downloadDocument(
        PpdbApplicant $applicant,
        PpdbDocument $document,
        PpdbDocumentStorage $storage,
    ): StreamedResponse {
        abort_unless($document->ppdb_applicant_id === $applicant->getKey(), 404);
        abort_unless(Storage::disk($storage->disk())->exists($document->stored_path), 404);

        return Storage::disk($storage->disk())->download(
            $document->stored_path,
            $document->original_name,
            [
                'Content-Type' => $document->mime_type,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
        );
    }

    public function printApplicant(PpdbApplicant $applicant): View
    {
        $applicant->load(['period', 'documents', 'consent', 'statusHistories.changedBy']);

        return view('admin.ppdb.print.applicant', compact('applicant'));
    }

    public function printRecap(PrintPpdbRecapRequest $request): View
    {
        $filters = $request->validated();
        $applicants = $this->filteredQuery($filters)
            ->whereNot('status', PpdbApplicantStatus::Draft)
            ->orderBy('full_name')
            ->get();
        $period = isset($filters['period_id'])
            ? PpdbPeriod::query()->find($filters['period_id'])
            : null;

        return view('admin.ppdb.print.recap', compact('applicants', 'period', 'filters'));
    }

    private function filteredQuery(array $filters)
    {
        return PpdbApplicant::query()
            ->with('period')
            ->when($filters['period_id'] ?? null, fn ($query, $periodId) => $query->where('ppdb_period_id', $periodId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('full_name', 'like', "%{$search}%")
                        ->orWhere('registration_number', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                });
            });
    }
}
