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
    case PpdbChatbotFoundation = 'ppdb_chatbot_foundation';
    case ComplaintChatbotFoundation = 'complaint_chatbot_foundation';

    public function label(): string
    {
        return match ($this) {
            self::SchoolChatbot => 'Chatbot Informasi Sekolah',
            self::ContentAssistant => 'Asisten Konten',
            self::AiSearch => 'Pencarian AI',
            self::GroundedRetrieval => 'Pengambilan Kontekstual',
            self::SourceLinks => 'Tautan Sumber',
            self::EvaluationLogging => 'Logging Evaluasi',
            self::PpdbChatbotFoundation => 'Fondasi Chatbot PPDB',
            self::ComplaintChatbotFoundation => 'Fondasi Chatbot Pengaduan',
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

    public static function providerFeatures(): array
    {
        return [
            ...self::phase8Features(),
            self::PpdbChatbotFoundation,
            self::ComplaintChatbotFoundation,
        ];
    }
}
