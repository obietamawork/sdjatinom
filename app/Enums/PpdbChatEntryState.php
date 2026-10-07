<?php

namespace App\Enums;

enum PpdbChatEntryState: string
{
    case Welcome = 'welcome';
    case Collecting = 'collecting';
    case Review = 'review';
    case Documents = 'documents';
    case Consent = 'consent';
    case Submitted = 'submitted';
    case Handoff = 'handoff';
    case Cancelled = 'cancelled';
}
