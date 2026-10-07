<?php

namespace App\Enums;

enum ComplaintChatEntryAction: string
{
    case Start = 'complaint_entry_start';
    case Anonymous = 'complaint_entry_anonymous';
    case Identified = 'complaint_entry_identified';
    case Skip = 'complaint_entry_skip';
    case Confirm = 'complaint_entry_confirm';
    case OpenForm = 'complaint_entry_open_form';
    case Cancel = 'complaint_entry_cancel';
    case Restart = 'complaint_entry_restart';

    public function label(): string
    {
        return match ($this) {
            self::Start => 'Mulai Pengisian',
            self::Anonymous => 'Pilih Anonim',
            self::Identified => 'Cantumkan Identitas',
            self::Skip => 'Lewati',
            self::Confirm => 'Konfirmasi dan Kirim',
            self::OpenForm => 'Buka Formulir',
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
