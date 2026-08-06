<?php

namespace App\Enums;

enum AiFeature: string
{
    case SchoolChatbot = 'school_chatbot';
    case ContentAssistant = 'content_assistant';
    case AiSearch = 'ai_search';
    case GroundedRetrieval = 'grounded_retrieval';
    case SourceLinks = 'source_links';
    case EvaluationLogging = 'evaluation_logging';

    public function label(): string
    {
        return match ($this) {
            self::SchoolChatbot => 'Chatbot Informasi Sekolah',
            self::ContentAssistant => 'Asisten Konten',
            self::AiSearch => 'Pencarian AI',
            self::GroundedRetrieval => 'Pengambilan Kontekstual',
            self::SourceLinks => 'Tautan Sumber',
            self::EvaluationLogging => 'Logging Evaluasi',
        };
    }

    public static function phase8Features(): array
    {
        return [
            self::SchoolChatbot,
            self::ContentAssistant,
            self::AiSearch,
        ];
    }
}
