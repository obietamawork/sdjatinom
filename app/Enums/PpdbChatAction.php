<?php

namespace App\Enums;

enum PpdbChatAction: string
{
    case ViewRequirements = 'ppdb_view_requirements';
    case ViewSchedule = 'ppdb_view_schedule';
    case ExplainProcess = 'ppdb_explain_process';
    case OpenForm = 'ppdb_open_form';
    case CheckDocuments = 'ppdb_check_documents';
    case ContactSchool = 'contact_school';
    case Finish = 'ppdb_finish';
    case Cancel = 'ppdb_cancel';
    case Restart = 'ppdb_restart';

    public function label(): string
    {
        return match ($this) {
            self::ViewRequirements => 'Lihat Persyaratan',
            self::ViewSchedule => 'Lihat Jadwal',
            self::ExplainProcess => 'Cara Mendaftar',
            self::OpenForm => 'Buka Formulir PPDB',
            self::CheckDocuments => 'Cek Kelengkapan Dokumen',
            self::ContactSchool => 'Hubungi Sekolah',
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
