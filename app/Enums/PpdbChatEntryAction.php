<?php

namespace App\Enums;

enum PpdbChatEntryAction: string
{
    case Start = 'ppdb_entry_start';
    case Skip = 'ppdb_entry_skip';
    case Confirm = 'ppdb_entry_confirm';
    case Submit = 'ppdb_entry_submit';
    case OpenForm = 'ppdb_entry_open_form';
    case Cancel = 'ppdb_entry_cancel';
    case Restart = 'ppdb_entry_restart';

    public function label(): string
    {
        return match ($this) {
            self::Start => 'Mulai Isi Data',
            self::Skip => 'Lewati',
            self::Confirm => 'Konfirmasi Data dan Lanjut',
            self::Submit => 'Saya Setuju dan Kirim Pendaftaran',
            self::OpenForm => 'Buka Formulir Standar',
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
