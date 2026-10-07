<?php

namespace App\Actions\Ppdb;

use App\Enums\PpdbApplicantStatus;
use App\Enums\PpdbDocumentType;
use App\Models\PpdbApplicant;
use App\Services\PublicTracking\TrackingTokenService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitPpdbApplicationAction
{
    public function __construct(private readonly TrackingTokenService $trackingTokens) {}

    public function execute(
        PpdbApplicant $applicant,
        ?string $ipAddress,
        ?string $userAgent,
        string $trackingToken,
    ): PpdbApplicant {
        return DB::transaction(function () use ($applicant, $ipAddress, $userAgent, $trackingToken) {
            $locked = PpdbApplicant::query()
                ->with(['period', 'documents'])
                ->lockForUpdate()
                ->findOrFail($applicant->getKey());

            if ($locked->status !== PpdbApplicantStatus::Draft) {
                throw ValidationException::withMessages([
                    'consent' => 'Pendaftaran ini sudah pernah dikirim.',
                ]);
            }

            if (! $locked->period->isOpen()) {
                throw ValidationException::withMessages([
                    'consent' => 'Periode PPDB sudah tidak dibuka.',
                ]);
            }

            $documentTypes = $locked->documents->pluck('type')->map->value->all();
            $missing = collect(PpdbDocumentType::cases())
                ->reject(fn (PpdbDocumentType $type) => in_array($type->value, $documentTypes, true))
                ->map->label()
                ->all();

            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'consent' => 'Dokumen belum lengkap: '.implode(', ', $missing).'.',
                ]);
            }

            $registrationNumber = $this->registrationNumber($locked);
            $fromStatus = $locked->status;
            $locked->update([
                'registration_number' => $registrationNumber,
                'tracking_token_hash' => $this->trackingTokens->hash($trackingToken),
                'status' => PpdbApplicantStatus::Submitted,
                'submitted_at' => now(),
            ]);

            $locked->consent()->create([
                'consent_version' => (string) config('ppdb.consent_version', '2026-01'),
                'consented_at' => now(),
                'ip_address' => $ipAddress,
                'user_agent' => mb_substr((string) $userAgent, 0, 500),
            ]);

            $locked->statusHistories()->create([
                'from_status' => $fromStatus,
                'to_status' => PpdbApplicantStatus::Submitted,
                'note' => 'Pendaftaran dikirim oleh orang tua/wali.',
            ]);

            return $locked->refresh()->load(['period', 'documents', 'consent', 'statusHistories']);
        });
    }

    private function registrationNumber(PpdbApplicant $applicant): string
    {
        $year = preg_replace('/\D+/', '', explode('/', $applicant->period->school_year)[0]) ?: now()->format('Y');

        return sprintf('PPDB-%s-%05d', $year, $applicant->getKey());
    }
}
