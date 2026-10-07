<?php

namespace App\Http\Controllers;

use App\Actions\Ppdb\SavePpdbDraftAction;
use App\Actions\Ppdb\SubmitPpdbApplicationAction;
use App\Enums\PpdbApplicantStatus;
use App\Http\Requests\Public\StorePpdbApplicationRequest;
use App\Http\Requests\Public\SubmitPpdbApplicationRequest;
use App\Http\Requests\Public\TrackPpdbApplicationRequest;
use App\Models\PpdbApplicant;
use App\Models\PpdbPeriod;
use App\Services\Ppdb\PpdbEmailNotificationService;
use App\Services\PublicTracking\TrackingTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PpdbController extends Controller
{
    public function index(): View
    {
        $period = PpdbPeriod::query()->active()->latest('starts_at')->first();

        return view('ppdb.index', compact('period'));
    }

    public function create(): View|RedirectResponse
    {
        $period = PpdbPeriod::query()->open()->latest('starts_at')->first();

        if ($period === null) {
            return redirect()->route('ppdb.index')->with('error', 'Pendaftaran PPDB belum dibuka.');
        }

        $draft = $this->sessionDraft($period);

        return view('ppdb.create', compact('period', 'draft'));
    }

    public function store(StorePpdbApplicationRequest $request, SavePpdbDraftAction $action): RedirectResponse
    {
        $period = PpdbPeriod::query()->open()->latest('starts_at')->first();

        if ($period === null) {
            return redirect()->route('ppdb.index')->with('error', 'Pendaftaran PPDB belum dibuka.');
        }

        $draft = $this->sessionDraft($period);
        $applicant = $action->execute($period, $request->validated(), $draft);
        $request->session()->put('ppdb.draft_id', $applicant->getKey());

        return redirect()->route('ppdb.review')->with('success', 'Draft pendaftaran tersimpan. Periksa kembali sebelum dikirim.');
    }

    public function review(): View|RedirectResponse
    {
        $draft = $this->sessionDraft();

        if ($draft === null) {
            return redirect()->route('ppdb.create')->with('error', 'Draft pendaftaran tidak ditemukan.');
        }

        $draft->load(['period', 'documents']);

        return view('ppdb.review', compact('draft'));
    }

    public function submit(
        SubmitPpdbApplicationRequest $request,
        SubmitPpdbApplicationAction $action,
        TrackingTokenService $trackingTokens,
        PpdbEmailNotificationService $emailNotifications,
    ): RedirectResponse {
        $draft = $this->sessionDraft();

        if ($draft === null) {
            return redirect()->route('ppdb.create')->with('error', 'Draft pendaftaran tidak ditemukan.');
        }

        $trackingToken = $trackingTokens->issue();
        $applicant = $action->execute($draft, $request->ip(), $request->userAgent(), $trackingToken);
        $request->session()->forget('ppdb.draft_id');
        $request->session()->regenerate();
        $request->session()->put([
            'ppdb.submitted_id' => $applicant->getKey(),
            'ppdb.submitted_tracking_token' => $trackingToken,
        ]);
        $emailNotifications->sendSubmissionReceived($applicant, $trackingToken);

        return redirect()->route('ppdb.success');
    }

    public function success(): View|RedirectResponse
    {
        $applicantId = session('ppdb.submitted_id');
        $applicant = $applicantId
            ? PpdbApplicant::query()
                ->with('period')
                ->whereKey($applicantId)
                ->whereNot('status', PpdbApplicantStatus::Draft)
                ->first()
            : null;

        if ($applicant === null) {
            return redirect()->route('ppdb.index');
        }

        return view('ppdb.success', compact('applicant'));
    }

    public function tracking(): View
    {
        return view('ppdb.tracking');
    }

    public function track(TrackPpdbApplicationRequest $request, TrackingTokenService $trackingTokens): View|RedirectResponse
    {
        $data = $request->validated();
        $applicant = PpdbApplicant::query()
            ->with(['period', 'statusHistories' => fn ($query) => $query->reorder('created_at')->oldest()])
            ->where('registration_number', $data['registration_number'])
            ->whereNot('status', PpdbApplicantStatus::Draft)
            ->first();

        if ($applicant === null || ! $trackingTokens->matches($applicant->tracking_token_hash, $data['tracking_token'])) {
            return redirect()->route('ppdb.tracking')
                ->withInput(['registration_number' => $data['registration_number']])
                ->withErrors(['tracking_token' => 'Nomor pendaftaran atau kode tracking tidak cocok.']);
        }

        return view('ppdb.track-result', compact('applicant'));
    }

    private function sessionDraft(?PpdbPeriod $period = null): ?PpdbApplicant
    {
        $draftId = session('ppdb.draft_id');

        if (! $draftId) {
            return null;
        }

        return PpdbApplicant::query()
            ->with('documents')
            ->whereKey($draftId)
            ->where('status', PpdbApplicantStatus::Draft)
            ->when($period, fn ($query) => $query->whereBelongsTo($period, 'period'))
            ->first();
    }
}
