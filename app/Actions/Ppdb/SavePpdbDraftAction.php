<?php

namespace App\Actions\Ppdb;

use App\Enums\PpdbApplicantStatus;
use App\Enums\PpdbDocumentType;
use App\Models\PpdbApplicant;
use App\Models\PpdbPeriod;
use App\Services\Ppdb\PpdbDocumentStorage;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class SavePpdbDraftAction
{
    public function __construct(private readonly PpdbDocumentStorage $storage) {}

    /** @param array<string, mixed> $data */
    public function execute(PpdbPeriod $period, array $data, ?PpdbApplicant $draft = null): PpdbApplicant
    {
        $newPaths = [];
        $oldPaths = [];

        try {
            $applicant = DB::transaction(function () use ($period, $data, $draft, &$newPaths, &$oldPaths) {
                if ($draft !== null && $draft->status !== PpdbApplicantStatus::Draft) {
                    throw new DomainException('Pendaftaran yang sudah dikirim tidak dapat diubah.');
                }

                $applicant = $draft ?? new PpdbApplicant;
                $applicant->fill($this->applicantData($data));
                $applicant->period()->associate($period);
                $applicant->status = PpdbApplicantStatus::Draft;
                $applicant->save();

                foreach (PpdbDocumentType::cases() as $type) {
                    $file = $data[$type->inputName()] ?? null;

                    if (! $file instanceof UploadedFile) {
                        continue;
                    }

                    $metadata = $this->storage->store($file, $applicant, $type);
                    $newPaths[] = $metadata['stored_path'];
                    $existing = $applicant->documents()->where('type', $type->value)->first();

                    if ($existing !== null) {
                        $oldPaths[] = $existing->stored_path;
                        $existing->update($metadata);
                    } else {
                        $applicant->documents()->create($metadata);
                    }
                }

                return $applicant->load(['period', 'documents']);
            });
        } catch (Throwable $exception) {
            foreach ($newPaths as $path) {
                $this->storage->delete($path);
            }

            throw $exception;
        }

        foreach ($oldPaths as $path) {
            $this->storage->delete($path);
        }

        return $applicant;
    }

    /** @return array<string, mixed> */
    private function applicantData(array $data): array
    {
        return collect($data)->only([
            'full_name', 'nisn', 'nik', 'gender', 'birth_place', 'birth_date', 'address',
            'previous_school', 'guardian_name', 'guardian_relationship', 'guardian_phone',
            'guardian_email',
        ])->all();
    }
}
