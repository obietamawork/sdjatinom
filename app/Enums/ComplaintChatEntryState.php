<?php

namespace App\Enums;

enum ComplaintChatEntryState: string
{
    case Welcome = 'welcome';
    case Collecting = 'collecting';
    case Review = 'review';
    case Handoff = 'handoff';
    case Cancelled = 'cancelled';
}
