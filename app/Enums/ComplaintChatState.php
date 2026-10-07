<?php

namespace App\Enums;

enum ComplaintChatState: string
{
    case Welcome = 'welcome';
    case ChooseAnonymous = 'choose_anonymous';
    case ExplainProcess = 'explain_process';
    case RedirectToForm = 'redirect_to_form';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
