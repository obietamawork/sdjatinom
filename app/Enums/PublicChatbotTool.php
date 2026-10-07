<?php

namespace App\Enums;

enum PublicChatbotTool: string
{
    case SchoolInformation = 'school_information';
    case PpdbRegistration = 'ppdb_registration';
    case ComplaintSubmission = 'complaint_submission';
}
