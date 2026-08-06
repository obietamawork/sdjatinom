# AI Infrastructure

## Overview

This document describes the AI infrastructure for SD Negeri 1 Jatinom.

**Phase 7** implements the foundation layer: provider contract, OpenRouter service, configurable models, timeouts, retries, structured-output validation, action whitelist, rate limiting, usage logging, feature flags, non-AI fallback behavior, and fake provider testing.

**Phase 8** implements the main AI features: school information chatbot, grounded official-content retrieval, source links, admin content assistant with original-versus-suggestion comparison, AI-assisted public search, database search fallback, and thesis evaluation logging through `ai_usage_logs`.

**Phase 9** (PPDB and complaint chatbot foundations) is not yet implemented.

## Architecture

```
Application Code (Phase 8+)
        |
        v
   AiManager (orchestrator)
        |
        v
   AiProvider (contract)
        |
        +-- OpenRouterProvider (real)
        +-- FakeAiProvider (testing)
```

The `AiManager` is the single entry point for all AI features. It:

1. Checks the feature flag.
2. Validates input limits.
3. Applies rate limiting.
4. Selects the provider and model.
5. Sends the provider request.
6. Parses the response.
7. Validates structured output.
8. Validates suggested actions against the whitelist.
9. Creates usage logs.
10. Returns a response or fallback.

## Provider Contract

**File:** `app/Contracts/Ai/AiProvider.php`

```php
interface AiProvider
{
    public function generate(AiRequest $request): AiResponse;
}
```

The contract is provider-agnostic. OpenRouter is the default provider. The fake provider is used in testing.

## OpenRouter Configuration

### Environment Variables

```env
AI_ENABLED=false
AI_PROVIDER=openrouter

OPENROUTER_API_KEY=
OPENROUTER_BASE_URL=https://openrouter.ai/api/v1

OPENROUTER_MODEL=nvidia/nemotron-3-ultra-550b-a55b:free
OPENROUTER_FALLBACK_MODEL=deepseek/deepseek-v4-flash

AI_TIMEOUT_SECONDS=20
AI_CONNECT_TIMEOUT_SECONDS=5
AI_MAX_RETRIES=1
AI_RETRY_DELAY_MS=300

AI_LOGGING_ENABLED=true
AI_LOG_PROMPTS=false
AI_LOG_RESPONSES=false

AI_MAX_INPUT_CHARACTERS=12000
AI_MAX_OUTPUT_TOKENS=1200
AI_TEMPERATURE=0.2
```

### API Key

The API key is stored in `config/services.php`:

```php
'openrouter' => [
    'api_key' => env('OPENROUTER_API_KEY'),
],
```

It is read through `config('services.openrouter.api_key')`. Never call `env()` at runtime.

The API key must never be:
- Exposed to the browser.
- Stored in the database.
- Logged in plain text.
- Included in exception messages.
- Displayed in admin UI.
- Sent to AI prompts.

## Models

### Primary Model

`nvidia/nemotron-3-ultra-550b-a55b:free`

Used for:
- Default requests (Phase 7).
- Live diagnostic smoke test.
- OpenRouter integration testing.
- Default model for Phase 8 features (until per-feature override).

### Fallback Model

`deepseek/deepseek-v4-flash`

Used only after primary model failure meeting eligible conditions.

### Fallback Conditions (Eligible)

- Timeout.
- Connection failure.
- HTTP 429.
- HTTP 502, 503, 504.
- Model temporarily unavailable from provider.

### Fallback Conditions (Not Eligible)

- HTTP 400 (bad request).
- HTTP 401, 403 (auth).
- API key missing.
- Structured-output validation failure.
- Action whitelist rejection.
- Input validation failure.
- Feature disabled.
- Internal rate limit.
- Content or safety rejection.

### Fallback Order

```
Primary request
  → limited retry primary (transient only)
  → fallback model (one attempt, if eligible)
  → non-AI fallback
```

### Model Override

Model override is allowed only from trusted application code. Public users cannot select arbitrary models.

## Feature Flags

All AI features are disabled by default. They are configured in `config/ai.php` under `features` and backed by environment variables:

```env
AI_FEATURE_SCHOOL_CHATBOT=false
AI_FEATURE_CONTENT_ASSISTANT=false
AI_FEATURE_AI_SEARCH=false
AI_FEATURE_GROUNDED_RETRIEVAL=false
AI_FEATURE_SOURCE_LINKS=false
AI_FEATURE_EVALUATION_LOGGING=false
```

Feature flags are managed through `AiFeatureManager`.

## DTOs / Value Objects

| Class | File |
|---|---|
| `AiRequest` | `app/Data/Ai/AiRequest.php` |
| `AiResponse` | `app/Data/Ai/AiResponse.php` |
| `AiMessage` | `app/Data/Ai/AiMessage.php` |
| `AiUsage` | `app/Data/Ai/AiUsage.php` |
| `AiStructuredResult` | `app/Data/Ai/AiStructuredResult.php` |

All are `readonly` (immutable).

## Timeouts

- Connect timeout: configurable, default 5 seconds.
- Total timeout: configurable, default 20 seconds.

## Retry

Limited retry for safe transient failures only:
- Connection failure.
- Timeout.
- HTTP 429.
- HTTP 502, 503, 504.

Default: 1 retry (one extra attempt).

No retry for auth errors, validation failures, or content policy rejections.

## Structured Output Validation

The `AiSchemaValidator` validates JSON responses against a schema:

1. Strip markdown code fences.
2. Parse JSON.
3. Check required fields.
4. Validate types.
5. Validate enum values.
6. Check max lengths.
7. Check max output length.

## Action Whitelist

Allowed actions (Phase 7):

| Action | Description |
|---|---|
| `none` | No action suggested |
| `show_source` | Reference a source |
| `open_public_page` | Open a public page |
| `suggest_search_query` | Suggest a search |
| `ask_clarifying_question` | Ask for clarification |

The following actions are explicitly forbidden:
`create`, `update`, `delete`, `publish`, `approve`, `reject`, `execute_sql`, `send_email`, `upload_file`, `change_status`.

## Rate Limiting

Uses Laravel's built-in `RateLimiter` facade. Limits are per feature:

| Feature | Rate |
|---|---|
| `school_chatbot` | 10 requests/minute |
| `content_assistant` | 5 requests/minute |
| `ai_search` | 15 requests/minute |

Rate limit key is based on authenticated user ID or a session hash.

## Usage Logging

**Table:** `ai_usage_logs`

Stored metrics:

| Column | Description |
|---|---|
| `request_uuid` | Unique request identifier |
| `feature` | Feature identifier |
| `provider` | Provider name |
| `model` | Model used |
| `status` | `success` or `error` |
| `error_category` | Error category |
| `input_characters` | Input length |
| `output_characters` | Output length |
| `prompt_tokens` | Prompt tokens |
| `completion_tokens` | Completion tokens |
| `total_tokens` | Total tokens |
| `latency_ms` | Response time |
| `retry_count` | Number of retries |
| `fallback_used` | Whether fallback was used |
| `user_id` | Nullable, null on user delete |
| `session_hash` | Hashed session identifier |

Not stored:
- Raw prompts.
- Raw responses.
- API keys.
- Authorization headers.
- Full IP addresses.

## Redaction

The `AiSensitiveDataRedactor` detects and redacts:

- Email addresses.
- Phone numbers (Indonesia format: `+62`, `0`, `62` prefix, 8-15 digits).
- NIK-like 16-digit numbers.
- Bearer tokens.
- API keys (`sk-...` pattern).
- Password assignments.
- `.env` assignments (`OPENROUTER_API_KEY=`, `DB_PASSWORD=`, etc.).
- Database URLs.
- Private file paths.

## Fallback (Non-AI)

The `AiFallbackService` provides safe Bahasa Indonesia messages:

| Condition | Message |
|---|---|
| Feature disabled | "Fitur bantuan AI sedang tidak diaktifkan." |
| Timeout | "Layanan bantuan AI sedang lambat. Silakan coba kembali atau gunakan pencarian biasa." |
| Provider error | "Layanan bantuan AI sementara tidak tersedia." |
| Rate limited | "Terlalu banyak permintaan. Silakan tunggu beberapa saat sebelum mencoba lagi." |
| Validation failed | "Jawaban AI tidak dapat digunakan dengan aman. Silakan gunakan fitur non-AI." |
| Configuration error | "Fitur bantuan AI belum dikonfigurasi. Silakan hubungi administrator." |

Fallback never exposes exceptions, raw provider responses, or internal status codes.

## Fake Provider

`FakeAiProvider` is used in testing. Features:

- Queue predefined responses.
- Return success, structured success, timeout, provider error, invalid JSON.
- Record received requests.
- Track call count.
- `assertNoCall()` method.

## Diagnostic Command

```
php artisan ai:diagnose
```

Shows configuration without secrets:

- AI enabled/disabled.
- Provider.
- Primary model.
- Fallback model.
- API key configured (yes/no).
- Timeout values.
- Retry settings.
- Logging state.
- Feature flags.

```
php artisan ai:diagnose --live
```

Live smoke test (requires API key):
- Sends a safe structured prompt.
- Validates JSON response.
- Shows resolved model and fallback state.
- Does not store raw prompts/responses.
- Does not modify database content.

## Files

### New Files (Phase 7)

```
app/Contracts/Ai/AiProvider.php
app/Data/Ai/AiMessage.php
app/Data/Ai/AiRequest.php
app/Data/Ai/AiResponse.php
app/Data/Ai/AiStructuredResult.php
app/Data/Ai/AiUsage.php
app/Enums/AiAction.php
app/Enums/AiErrorCategory.php
app/Enums/AiFeature.php
app/Models/AiUsageLog.php
app/Providers/AiServiceProvider.php
app/Services/Ai/AiActionRegistry.php
app/Services/Ai/AiFallbackService.php
app/Services/Ai/AiFeatureManager.php
app/Services/Ai/AiManager.php
app/Services/Ai/AiModelRegistry.php
app/Services/Ai/AiRateLimiter.php
app/Services/Ai/AiSchemaValidator.php
app/Services/Ai/AiSensitiveDataRedactor.php
app/Services/Ai/AiStructuredSchema.php
app/Services/Ai/AiUsageLogger.php
app/Services/Ai/FakeAiProvider.php
app/Services/Ai/OpenRouterProvider.php
app/Console/Commands/AiDiagnoseCommand.php
config/ai.php
database/migrations/2026_07_26_000001_create_ai_usage_logs_table.php
tests/Unit/Ai/AiActionRegistryTest.php
tests/Unit/Ai/AiEnumTest.php
tests/Unit/Ai/AiRedactorTest.php
tests/Unit/Ai/AiSchemaValidatorTest.php
tests/Feature/Ai/AiConfigTest.php
tests/Feature/Ai/AiDiagnosticTest.php
tests/Feature/Ai/AiFallbackTest.php
tests/Feature/Ai/AiManagerTest.php
tests/Feature/Ai/AiSecurityTest.php
tests/Feature/Ai/AiUsageLoggingTest.php
tests/Feature/Ai/FakeAiProviderTest.php
tests/Feature/Ai/OpenRouterProviderTest.php
docs/30-ai-infrastructure.md
docs/31-ai-security-and-privacy.md
```

### Modified Files (Phase 7)

```
.env.example
bootstrap/providers.php
config/services.php
routes/console.php
docs/02-development-roadmap.md
docs/07-ai-integration.md
docs/08-database.md
docs/09-deployment.md
docs/10-testing-and-review.md
README.md
```

## Deferred Work

The following remain for future phases:

- **Phase 9:** PPDB chatbot foundation, complaint chatbot foundation.
- **Phase 5:** Standard PPDB (deferred by user instruction).
- **Phase 6:** Standard complaints (deferred by user instruction).
- **Final Phase 4 visual acceptance:** responsive and accessibility manual checks still require browser/device review even though UI polish was improved during Phase 8.
