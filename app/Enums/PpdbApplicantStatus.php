<?php

namespace App\Enums;

enum PpdbApplicantStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case NeedsRevision = 'needs_revision';
    case Verified = 'verified';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Terkirim',
            self::UnderReview => 'Sedang Ditinjau',
            self::NeedsRevision => 'Perlu Perbaikan',
            self::Verified => 'Terverifikasi',
            self::Accepted => 'Diterima',
            self::Rejected => 'Ditolak',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Submitted => 'info',
            self::UnderReview => 'primary',
            self::NeedsRevision => 'warning',
            self::Verified => 'success',
            self::Accepted => 'success',
            self::Rejected => 'danger',
        };
    }

    /** @return array<int, self> */
    public function allowedAdminTransitions(): array
    {
        return match ($this) {
            self::Submitted => [self::UnderReview, self::NeedsRevision, self::Rejected],
            self::UnderReview => [self::NeedsRevision, self::Verified, self::Rejected],
            self::NeedsRevision => [self::UnderReview, self::Rejected],
            self::Verified => [self::Accepted, self::Rejected],
            self::Draft, self::Accepted, self::Rejected => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedAdminTransitions(), true);
    }
}
