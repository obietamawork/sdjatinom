<?php

namespace Tests\Unit\Ai;

use App\Services\Ai\AiSchemaValidator;
use App\Services\Ai\AiStructuredSchema;
use PHPUnit\Framework\TestCase;

class AiSchemaValidatorTest extends TestCase
{
    private AiSchemaValidator $validator;

    private AiStructuredSchema $defaultSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new AiSchemaValidator;
        $this->defaultSchema = AiStructuredSchema::default();
    }

    public function test_valid_json_passes(): void
    {
        $json = '{"answer": "SD Negeri 1 Jatinom adalah sekolah dasar.", "suggested_actions": [], "sources": [], "confidence": "high"}';
        $result = $this->validator->validate($json, $this->defaultSchema);

        $this->assertTrue($result->valid);
        $this->assertNotNull($result->data);
    }

    public function test_fenced_json_passes(): void
    {
        $json = "```json\n{\"answer\": \"Test\", \"suggested_actions\": []}\n```";
        $result = $this->validator->validate($json, $this->defaultSchema);

        $this->assertTrue($result->valid);
    }

    public function test_invalid_json_fails(): void
    {
        $result = $this->validator->validate('{invalid json}', $this->defaultSchema);

        $this->assertFalse($result->valid);
        $this->assertStringContainsString('Invalid JSON', $result->error ?? '');
    }

    public function test_missing_required_field_fails(): void
    {
        $schema = new AiStructuredSchema(
            fields: ['answer' => 'string', 'suggested_actions' => 'array'],
            required: ['answer', 'suggested_actions'],
        );

        $json = '{"answer": "Test"}';
        $result = $this->validator->validate($json, $schema);

        $this->assertFalse($result->valid);
        $this->assertStringContainsString('suggested_actions', $result->error ?? '');
    }

    public function test_schema_defaults_fill_safe_missing_array_fields(): void
    {
        $json = '{"answer": "Test"}';
        $result = $this->validator->validate($json, $this->defaultSchema);

        $this->assertTrue($result->valid);
        $this->assertSame([], $result->data['suggested_actions']);
        $this->assertSame([], $result->data['sources']);
    }

    public function test_wrong_type_fails(): void
    {
        $json = '{"answer": "Test", "suggested_actions": "not_an_array"}';
        $result = $this->validator->validate($json, $this->defaultSchema);

        $this->assertFalse($result->valid);
        $this->assertStringContainsString('suggested_actions', $result->error ?? '');
    }

    public function test_invalid_enum_fails(): void
    {
        $json = '{"answer": "Test", "suggested_actions": [], "confidence": "very_high"}';
        $result = $this->validator->validate($json, $this->defaultSchema);

        $this->assertFalse($result->valid);
        $this->assertStringContainsString('confidence', $result->error ?? '');
    }

    public function test_oversized_output_fails(): void
    {
        $schema = new AiStructuredSchema(
            fields: ['answer' => 'string'],
            required: ['answer'],
            maxOutputLength: 10,
        );

        $json = '{"answer": "This is a very long answer that exceeds the maximum length"}';
        $result = $this->validator->validate($json, $schema);

        $this->assertFalse($result->valid);
        $this->assertStringContainsString('exceeds', $result->error ?? '');
    }

    public function test_string_max_length_exceeded_fails(): void
    {
        $schema = new AiStructuredSchema(
            fields: ['answer' => 'string'],
            required: ['answer'],
            maxLengths: ['answer' => 5],
        );

        $json = '{"answer": "too long answer"}';
        $result = $this->validator->validate($json, $schema);

        $this->assertFalse($result->valid);
        $this->assertStringContainsString('answer', $result->error ?? '');
    }

    public function test_strip_code_fences_removes_markers(): void
    {
        $text = "```json\n{\"key\": \"value\"}\n```";
        $result = $this->validator->stripCodeFences($text);

        $this->assertEquals('{"key": "value"}', $result);
    }

    public function test_strip_code_fences_handles_plain_json(): void
    {
        $text = '{"key": "value"}';
        $result = $this->validator->stripCodeFences($text);

        $this->assertEquals('{"key": "value"}', $result);
    }
}
