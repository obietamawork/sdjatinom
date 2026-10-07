<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case Received = 'new';
    case Verified = 'verified';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Baru',
            self::Verified => 'Terverifikasi',
            self::InProgress => 'Sedang Ditindaklanjuti',
            self::Resolved => 'Selesai',
            self::Rejected => 'Ditolak',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Received => 'info',
            self::Verified => 'primary',
            self::InProgress => 'warning',
            self::Resolved => 'success',
            self::Rejected => 'danger',
        };
    }

    /** @return array<int, self> */
    public function allowedAdminTransitions(): array
    {
        return match ($this) {
            self::Received => [self::Verified, self::Rejected],
            self::Verified => [self::InProgress, self::Rejected],
            self::InProgress => [self::Resolved, self::Rejected],
            self::Resolved, self::Rejected => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedAdminTransitions(), true);
    }
}
