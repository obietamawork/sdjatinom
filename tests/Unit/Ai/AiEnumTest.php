<?php

namespace Tests\Unit\Ai;

use App\Enums\AiAction;
use App\Enums\AiErrorCategory;
use App\Enums\AiFeature;
use PHPUnit\Framework\TestCase;

class AiEnumTest extends TestCase
{
    public function test_ai_action_has_allowed_actions_for_phase_7(): void
    {
        $allowed = AiAction::allowedNames();

        $this->assertContains('none', $allowed);
        $this->assertContains('show_source', $allowed);
        $this->assertContains('open_public_page', $allowed);
        $this->assertContains('suggest_search_query', $allowed);
        $this->assertContains('ask_clarifying_question', $allowed);
    }

    public function test_ai_action_does_not_include_dangerous_actions(): void
    {
        $allowed = AiAction::allowedNames();

        $this->assertNotContains('create', $allowed);
        $this->assertNotContains('update', $allowed);
        $this->assertNotContains('delete', $allowed);
        $this->assertNotContains('publish', $allowed);
        $this->assertNotContains('execute_sql', $allowed);
        $this->assertNotContains('change_status', $allowed);
        $this->assertNotContains('send_email', $allowed);
        $this->assertNotContains('upload_file', $allowed);
        $this->assertNotContains('approve', $allowed);
        $this->assertNotContains('reject', $allowed);
    }

    public function test_ai_action_has_labels(): void
    {
        $this->assertIsString(AiAction::None->label());
        $this->assertIsString(AiAction::ShowSource->label());
    }

    public function test_ai_error_category_classification(): void
    {
        $this->assertTrue(AiErrorCategory::Timeout->isTransient());
        $this->assertTrue(AiErrorCategory::Connection->isTransient());
        $this->assertTrue(AiErrorCategory::RateLimited->isTransient());
        $this->assertTrue(AiErrorCategory::ProviderError->isTransient());

        $this->assertFalse(AiErrorCategory::Configuration->isTransient());
        $this->assertFalse(AiErrorCategory::InvalidResponse->isTransient());
        $this->assertFalse(AiErrorCategory::StructuredValidationFailed->isTransient());
        $this->assertFalse(AiErrorCategory::Disabled->isTransient());
        $this->assertFalse(AiErrorCategory::Unknown->isTransient());
    }

    public function test_ai_error_category_has_labels(): void
    {
        $this->assertIsString(AiErrorCategory::Timeout->label());
        $this->assertIsString(AiErrorCategory::Configuration->label());
    }

    public function test_ai_feature_values(): void
    {
        $this->assertEquals('school_chatbot', AiFeature::SchoolChatbot->value);
        $this->assertEquals('content_assistant', AiFeature::ContentAssistant->value);
        $this->assertEquals('ai_search', AiFeature::AiSearch->value);
    }

    public function test_ai_feature_phase8_features(): void
    {
        $phase8 = AiFeature::phase8Features();

        $this->assertContains(AiFeature::SchoolChatbot, $phase8);
        $this->assertContains(AiFeature::ContentAssistant, $phase8);
        $this->assertContains(AiFeature::AiSearch, $phase8);
    }
}
