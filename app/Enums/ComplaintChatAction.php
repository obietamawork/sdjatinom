<?php

namespace App\Enums;

enum ComplaintChatAction: string
{
    case ChooseAnonymous = 'complaint_choose_anonymous';
    case IncludeContact = 'complaint_include_contact';
    case ExplainProcess = 'complaint_explain_process';
    case OpenForm = 'complaint_open_form';
    case Finish = 'complaint_finish';
    case Cancel = 'complaint_cancel';
    case Restart = 'complaint_restart';

    public function label(): string
    {
        return match ($this) {
            self::ChooseAnonymous => 'Kirim Secara Anonim',
            self::IncludeContact => 'Cantumkan Kontak',
            self::ExplainProcess => 'Lihat Cara Kerja',
            self::OpenForm => 'Buka Form Pengaduan',
            self::Finish => 'Selesai',
            self::Cancel => 'Batalkan',
            self::Restart => 'Mulai Lagi',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $action) => $action->value, self::cases());
    }
}
