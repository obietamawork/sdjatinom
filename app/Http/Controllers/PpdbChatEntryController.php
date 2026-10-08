<?php

namespace App\Http\Controllers;

use App\Actions\Ppdb\SavePpdbDraftAction;
use App\Actions\Ppdb\SubmitPpdbApplicationAction;
use App\Data\Ai\FoundationChatbotResponse;
use App\Enums\PpdbApplicantStatus;
use App\Enums\PpdbChatEntryAction;
use App\Enums\PpdbChatEntryState;
use App\Enums\PpdbDocumentType;
use App\Http\Requests\PpdbChatEntryRequest;
use App\Models\PpdbApplicant;
use App\Models\PpdbPeriod;
use App\Services\Ai\Features\PpdbChatEntryService;
use App\Services\Ppdb\PpdbEmailNotificationService;
use App\Services\PublicTracking\TrackingTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class PpdbChatEntryController extends Controller
{
    public function __invoke(
        PpdbChatEntryRequest $request,
        PpdbChatEntryService $chat,
        SavePpdbDraftAction $saveDraft,
        SubmitPpdbApplicationAction $submit,
        TrackingTokenService $trackingTokens,
        PpdbEmailNotificationService $emailNotifications,
    ): JsonResponse {
        $session = $request->session();
        $stored = $session->get('ppdb.chat_entry', []);
        $state = PpdbChatEntryState::tryFrom((string) ($stored['state'] ?? PpdbChatEntryState::Welcome->value))
            ?? PpdbChatEntryState::Welcome;
        $data = is_array($stored['data'] ?? null) ? $stored['data'] : [];
        $document = $request->file('document');

        if ($document !== null) {
            if ($state !== PpdbChatEntryState::Documents) {
                throw ValidationException::withMessages(['document' => 'Dokumen belum dapat diunggah pada tahap ini.']);
            }

            $draft = $this->currentDraft($session->get('ppdb.draft_id'));
            if ($draft === null) {
                throw ValidationException::withMessages(['document' => 'Draft PPDB tidak ditemukan. Silakan mulai lagi.']);
            }

            $type = PpdbDocumentType::from((string) $request->validated('document_type'));
            if ($chat->nextDocument($draft) !== $type) {
                throw ValidationException::withMessages(['document_type' => 'Jenis dokumen tidak sesuai dengan tahap pengisian saat ini.']);
            }
            $applicant = $saveDraft->execute($draft->period, [$type->inputName() => $document], $draft);
            $result = $chat->afterDocumentUploaded($applicant);
        } else {
            $action = $request->validated('action')
                ? PpdbChatEntryAction::from($request->validated('action'))
                : null;

            $result = $chat->respond($state, $data, $action, $request->validated('message'));
        }

        if ($result->confirmed) {
            $period = PpdbPeriod::query()->open()->latest('starts_at')->firstOrFail();
            $draft = $this->currentDraft($session->get('ppdb.draft_id'));
            $applicant = $saveDraft->execute($period, $result->data, $draft);
            $session->put('ppdb.draft_id', $applicant->getKey());
            $result = $chat->afterDraftCreated($applicant);
        }

        if ($result->submitted) {
            $draft = $this->currentDraft($session->get('ppdb.draft_id'));
            if ($draft === null) {
                throw ValidationException::withMessages(['action' => 'Draft PPDB tidak ditemukan. Silakan mulai lagi.']);
            }

            $trackingToken = $trackingTokens->issue('PPDB');
            $applicant = $submit->execute($draft, $request->ip(), $request->userAgent(), $trackingToken);
            $session->forget(['ppdb.chat_entry', 'ppdb.draft_id']);
            $session->regenerate();
            $session->put([
                'ppdb.submitted_id' => $applicant->getKey(),
                'ppdb.submitted_tracking_token' => $trackingToken,
            ]);
            $emailNotifications->sendSubmissionReceived($applicant, $trackingToken);

            return response()->json((new FoundationChatbotResponse(
                answer: 'Pendaftaran berhasil dikirim. Kode pelacakan dan nomor pendaftaran tersedia pada halaman hasil. Simpan kode pelacakan untuk memantau status.',
                state: PpdbChatEntryState::Submitted->value,
                suggestedActions: [],
                redirectUrl: route('ppdb.success'),
                redirectLabel: 'Lihat Bukti Pendaftaran',
            ))->toArray());
        }

        if ($result->clear) {
            $session->forget('ppdb.chat_entry');
        } else {
            $session->put('ppdb.chat_entry', [
                'state' => $result->response->state,
                'data' => $result->nextField ? [...$result->data, '_next_field' => $result->nextField] : $result->data,
                'updated_at' => now()->toIso8601String(),
            ]);
        }

        return response()->json($result->response->toArray());
    }

    private function currentDraft(mixed $id): ?PpdbApplicant
    {
        if (! is_numeric($id)) {
            return null;
        }

        return PpdbApplicant::query()
            ->with(['period', 'documents'])
            ->whereKey((int) $id)
            ->where('status', PpdbApplicantStatus::Draft)
            ->first();
    }
}
