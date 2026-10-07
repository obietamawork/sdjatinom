<?php

namespace Tests\Unit\Complaints;

use App\Enums\ComplaintStatus;
use PHPUnit\Framework\TestCase;

class ComplaintStatusTest extends TestCase
{
    public function test_status_transitions_follow_the_administrative_workflow(): void
    {
        $this->assertTrue(ComplaintStatus::Received->canTransitionTo(ComplaintStatus::Verified));
        $this->assertTrue(ComplaintStatus::Verified->canTransitionTo(ComplaintStatus::InProgress));
        $this->assertTrue(ComplaintStatus::InProgress->canTransitionTo(ComplaintStatus::Resolved));
        $this->assertFalse(ComplaintStatus::Received->canTransitionTo(ComplaintStatus::Resolved));
        $this->assertSame([], ComplaintStatus::Resolved->allowedAdminTransitions());
        $this->assertSame([], ComplaintStatus::Rejected->allowedAdminTransitions());
    }
}
