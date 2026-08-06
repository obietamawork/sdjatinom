<?php

namespace App\Services\Ai;

class AiSensitiveDataRedactor
{
    /**
     * Redact sensitive patterns from a given string.
     */
    public function redact(string $text): string
    {
        $text = $this->redactNik($text);
        $text = $this->redactEmails($text);
        $text = $this->redactPhoneNumbers($text);
        $text = $this->redactBearerTokens($text);
        $text = $this->redactApiKeys($text);
        $text = $this->redactPasswordAssignments($text);
        $text = $this->redactEnvAssignments($text);
        $text = $this->redactDatabaseUrls($text);
        $text = $this->redactPrivatePaths($text);

        return $text;
    }

    public function redactEmails(string $text): string
    {
        return preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', '[EMAIL REDACTED]', $text);
    }

    public function redactPhoneNumbers(string $text): string
    {
        return preg_replace('/(?:\+62|0|62)[0-9]{8,15}\b/', '[PHONE REDACTED]', $text);
    }

    public function redactNik(string $text): string
    {
        return preg_replace('/\b\d{16}\b/', '[NIK REDACTED]', $text);
    }

    public function redactBearerTokens(string $text): string
    {
        return preg_replace('/Bearer\s+[A-Za-z0-9._-]+/', 'Bearer [TOKEN REDACTED]', $text);
    }

    public function redactApiKeys(string $text): string
    {
        // sk-... pattern (OpenAI-style)
        return preg_replace('/\bsk-[A-Za-z0-9_-]{10,}\b/', '[API KEY REDACTED]', $text);
    }

    public function redactPasswordAssignments(string $text): string
    {
        return preg_replace('/(password\s*[=:]\s*["\']?)([^"\'\s]{3,})/i', '$1[REDACTED]', $text);
    }

    public function redactEnvAssignments(string $text): string
    {
        // Match SENSITIVE_KEY=value patterns
        return preg_replace('/^(OPENROUTER_API_KEY|DB_PASSWORD|MAIL_PASSWORD|AWS_SECRET_ACCESS_KEY|APP_KEY)\s*=\s*.+$/m', '$1=[REDACTED]', $text);
    }

    public function redactDatabaseUrls(string $text): string
    {
        return preg_replace('#(mysql|pgsql|sqlite|sqlsrv)://[^@\s]+@#', '$1://[CREDENTIALS REDACTED]@', $text);
    }

    public function redactPrivatePaths(string $text): string
    {
        // Redact paths that look like private storage
        return preg_replace('#(/home/[\w-]+/(?!public_html)[^/\s][^\s]*)#', '[PRIVATE PATH REDACTED]', $text);
    }
}
