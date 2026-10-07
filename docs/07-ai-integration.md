# AI Integration

## Provider

Use OpenRouter through the Laravel backend.

The browser must never receive the API key.

## Architecture

See `docs/30-ai-infrastructure.md` for the full infrastructure documentation.
See `docs/31-ai-security-and-privacy.md` for security and privacy rules.
See `docs/35-phase9-chatbot-foundations.md` for the PPDB and complaint chatbot foundations.

```text
Browser
-> Laravel endpoint
-> Form Request
-> Rate limiter
-> Feature service
-> OpenRouter provider
-> Response/schema validation
-> Feature service
-> Safe response or controlled persistence
```

## Suggested Structure

```text
app/Services/Ai/
├── Contracts/
│   └── AiProvider.php
├── Features/
│   ├── SchoolChatbotService.php
│   ├── ContentAssistantService.php
│   ├── AiSearchService.php
│   ├── PpdbChatbotFoundationService.php
│   └── ComplaintChatbotFoundationService.php
├── Prompts/
├── Schemas/
├── AiManager.php
└── OpenRouterService.php
```

## Configuration

Use config files backed by environment variables:

```env
OPENROUTER_API_KEY=
OPENROUTER_BASE_URL=https://openrouter.ai/api/v1
OPENROUTER_TIMEOUT=30

AI_ENABLED=true
AI_MODEL_CHATBOT=
AI_MODEL_CONTENT=
AI_MODEL_SEARCH=
AI_MODEL_PPDB=
AI_MODEL_COMPLAINT=
```

Do not call `env()` outside config files.

## Provider Contract

Example:

```php
interface AiProvider
{
    public function generateText(
        AiRequestData $request,
    ): AiResponseData;

    public function generateStructured(
        AiRequestData $request,
        array $schema,
    ): AiResponseData;
}
```

## Safety

AI output is untrusted input.

Required controls:

- Timeout.
- Request size limit.
- Response size limit.
- Rate limit.
- JSON/schema validation.
- Action whitelist.
- Field whitelist.
- Model configuration.
- Error mapping.
- Non-AI fallback.
- Minimal personal data.
- Redacted logging.
- Prompt-injection resistance.

AI must not:

- Receive secrets.
- Receive database credentials.
- Generate executable SQL.
- Select arbitrary columns.
- Directly publish.
- Directly change statuses.
- Decide admissions.
- Declare guilt.
- Become the only information channel.

## School Chatbot

Use grounded retrieval:

```text
Question
-> Search official content
-> Select a small relevant context
-> Ask model to answer only from context
-> Return answer with source links
```

Common navigation questions such as guru, PPDB, pengaduan, berita, agenda,
fasilitas, prestasi, unduhan, galeri, and kontak also resolve to their official
public pages even when the related CMS collection is still empty. If the AI
provider is unavailable, these intents use a deterministic Indonesian response
with the same official source link.

Requests to start PPDB or submit a complaint are treated as deterministic tool
intents. Natural phrases such as `ingin melakukan pendaftaran`, `ingin
melaporkan masalah`, and `mau mengadu` bypass OpenRouter completely and switch
the same chat panel into a whitelisted backend workflow. The panel menu contains
Informasi Sekolah, Pendaftaran PPDB, and Pengaduan as conversation modes, not
navigation links. Backend state, validation, sessions, confirmation, private
file storage, and transactional actions remain authoritative.

When information is missing:

```text
Maaf, informasi tersebut belum tersedia pada website sekolah.
Silakan menghubungi pihak SD Negeri 1 Jatinom.
```

## Content Assistant

Supported actions may include:

- Correct spelling.
- Improve grammar.
- Make formal.
- Simplify.
- Summarize.
- Expand.
- Suggest titles.
- Create meta description.
- Flag ambiguous facts.
- Flag possible personal data.
- Suggest alt text or captions.

The admin must compare original and suggested text and explicitly accept, edit, or reject it.

No automatic publication.

## AI Search

AI may normalize or summarize a query, but database search remains authoritative.

If AI fails, show ordinary search results.

## Logging

Store metadata:

```text
feature
provider
model
request_id
prompt_tokens
completion_tokens
estimated_cost
response_time_ms
status
error_code
user_id
session_id
created_at
```

Do not store:

- API keys.
- Passwords.
- Cookies.
- Session tokens.
- Private documents.
- Full sensitive profiles.
- Unredacted sensitive complaint text unless explicitly required.

## Testing

Use Laravel HTTP fakes or provider fakes.

Test:

- Success.
- Timeout.
- Provider error.
- Invalid JSON.
- Invalid schema.
- Forbidden action.
- Rate limit.
- Feature disabled.
- Fallback.
