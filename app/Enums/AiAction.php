<?php

namespace App\Enums;

enum AiAction: string
{
    case None = 'none';
    case ShowSource = 'show_source';
    case OpenPublicPage = 'open_public_page';
    case SuggestSearchQuery = 'suggest_search_query';
    case AskClarifyingQuestion = 'ask_clarifying_question';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Tidak ada tindakan',
            self::ShowSource => 'Tampilkan sumber',
            self::OpenPublicPage => 'Buka halaman publik',
            self::SuggestSearchQuery => 'Saran pencarian',
            self::AskClarifyingQuestion => 'Ajukan pertanyaan klarifikasi',
        };
    }

    /**
     * The allowed action names for Phase 7.
     */
    public static function allowedNames(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
