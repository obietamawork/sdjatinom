<?php

namespace App\Enums;

enum PpdbChatState: string
{
    case Welcome = 'welcome';
    case Information = 'information';
    case ReadyToRegister = 'ready_to_register';
    case RedirectToForm = 'redirect_to_form';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
