<?php

namespace Tests\Unit\Ai;

use App\Services\Ai\AiSensitiveDataRedactor;
use PHPUnit\Framework\TestCase;

class AiRedactorTest extends TestCase
{
    private AiSensitiveDataRedactor $redactor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->redactor = new AiSensitiveDataRedactor;
    }

    public function test_redact_emails(): void
    {
        $result = $this->redactor->redact('Contact: admin@school.sch.id');
        $this->assertStringContainsString('[EMAIL REDACTED]', $result);
        $this->assertStringNotContainsString('admin@school.sch.id', $result);
    }

    public function test_redact_phone_numbers(): void
    {
        $result = $this->redactor->redact('Telp: 081234567890');
        $this->assertStringContainsString('[PHONE REDACTED]', $result);
        $this->assertStringNotContainsString('081234567890', $result);
    }

    public function test_redact_indonesian_phone(): void
    {
        $result = $this->redactor->redact('HP: +6281234567890');
        $this->assertStringContainsString('[PHONE REDACTED]', $result);
    }

    public function test_redact_nik(): void
    {
        $result = $this->redactor->redact('NIK: 3201011234567890');
        $this->assertStringContainsString('[NIK REDACTED]', $result);
        $this->assertStringNotContainsString('3201011234567890', $result);
    }

    public function test_redact_bearer_token(): void
    {
        $result = $this->redactor->redact('Authorization: Bearer sk-abc123def456');
        $this->assertStringContainsString('Bearer [TOKEN REDACTED]', $result);
    }

    public function test_redact_api_key(): void
    {
        $result = $this->redactor->redact('sk-proj-abcdef1234567890');
        $this->assertStringContainsString('[API KEY REDACTED]', $result);
    }

    public function test_redact_password_assignment(): void
    {
        $result = $this->redactor->redact('password = "supersecret"');
        $this->assertStringContainsString('[REDACTED]', $result);
    }

    public function test_redact_env_assignment(): void
    {
        $result = $this->redactor->redact("OPENROUTER_API_KEY=sk-my-key\nDB_PASSWORD=secret");
        $this->assertStringContainsString('OPENROUTER_API_KEY=[REDACTED]', $result);
        $this->assertStringContainsString('DB_PASSWORD=[REDACTED]', $result);
    }

    public function test_redact_database_url(): void
    {
        $result = $this->redactor->redact('mysql://user:pass@localhost/db');
        $this->assertStringContainsString('[CREDENTIALS REDACTED]', $result);
    }

    public function test_normal_school_info_preserved(): void
    {
        $text = 'SD Negeri 1 Jatinom beralamat di Jl. Raya Jatinom No. 1.';
        $result = $this->redactor->redact($text);
        $this->assertStringContainsString('SD Negeri 1 Jatinom', $result);
        $this->assertStringContainsString('Jl. Raya Jatinom No. 1', $result);
    }

    public function test_unicode_bahasa_indonesia_preserved(): void
    {
        $text = 'Sekolah memiliki 12 guru dan 180 siswa. Prestasi terakhir: Juara 1.';
        $result = $this->redactor->redact($text);
        $this->assertStringContainsString('Sekolah memiliki', $result);
        $this->assertStringContainsString('Juara 1', $result);
    }
}
