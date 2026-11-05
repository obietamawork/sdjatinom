# Phase 8 AI Features

## Status

Phase 8 is complete.

Implemented:

- School information chatbot.
- Grounded official-content retrieval.
- Source links controlled by feature flag.
- Admin content assistant.
- Original-versus-suggestion comparison UI.
- AI-assisted public search.
- Database search fallback.
- Thesis evaluation logging through `ai_usage_logs`.

Phase 9 foundations and the guided PPDB/complaint entry slices are complete.

## Public Chatbot

Route: `POST /chatbot/sekolah`

Controller: `App\Http\Controllers\PublicSchoolChatbotController`

Service flow:

```text
Question
-> Direct PPDB/complaint intents select a whitelisted backend tool
-> GroundedContentRetrievalService searches published official content
-> SchoolChatbotService sends small context to AiManager
-> AiManager validates structured JSON and allowed actions
-> JSON response returns answer, fallback flag, and source links
```

The chatbot never reads private documents, never decides PPDB status, and never changes complaint status.

The panel contains three conversation modes: school information, PPDB
registration, and complaint submission. The menu buttons do not navigate away.
They invoke only server-rendered endpoints and whitelisted actions. Natural
service requests select the same tools without spending AI credits. The PPDB
tool validates text fields, stores documents privately, records consent, and
submits through the normal PPDB action. The complaint tool creates a ticket only
after the visitor reviews and explicitly confirms the report.

If no official source is found, the provider is not called and the response is:

```text
Maaf, informasi tersebut belum tersedia pada website sekolah. Silakan menghubungi pihak SD Negeri 1 Jatinom.
```

Required feature flags:

```env
AI_ENABLED=true
AI_FEATURE_SCHOOL_CHATBOT=true
AI_FEATURE_GROUNDED_RETRIEVAL=true
AI_FEATURE_SOURCE_LINKS=true
```

## Grounded Retrieval

Service: `App\Services\Ai\Features\GroundedContentRetrievalService`

Allowed public sources:

- Site settings contact and school identity.
- Published pages.
- Published posts with active categories.
- Currently visible announcements.
- Published agendas.
- Public teachers and staff.
- Public facilities.
- Public achievements.
- Published downloads.

No arbitrary table or column selection is exposed to the model.

### Category questions

Visitors ask about a whole category ("Fasilitas apa saja?", "Siapa saja guru di sini?").
Those records rarely contain the question words, so keyword matching alone missed them
and the AI only received "see the Fasilitas page". When the question matches a
navigation intent for a content module (staff, news, announcements, agenda, facilities,
achievements, downloads), retrieval also loads that module's public records in its
normal display order (max 10, same visibility scopes) and lists them in the navigation
source excerpt.

Without AI (no API key, provider error, rate limit), the chatbot answers list questions
from those records: "Fasilitas yang tercatat di website sekolah: A, B. Detail lengkap ada
di halaman Fasilitas." An empty category keeps the existing pointer to its page.

### Conversational questions

A question that matches no school record ("kamu AI?", greetings, vague requests) still
goes to the AI, with a stricter instruction and only a map of public services as context.
The model may greet, explain what it can help with, ask what the user means, and point
to services, but is told not to state any school fact. If the AI fails, the existing
"informasi belum tersedia" reply is used.

### Structured output tolerance

Before 2026-11-05 a correct AI answer was discarded when the model wrote
`confidence: "tinggi"`, suggested an unknown action, or put a sentence around the JSON,
so visitors only saw the deterministic fallback. Now:

- The school chatbot schema asks only for `answer` (links come from the database).
- The validator extracts the JSON object from surrounding prose and drops fields the
  schema does not declare.
- The provider tells the model every enum value and max length the validator enforces.
- A rejected output logs the validator reason (field names only, no prompt or answer
  text) to `storage/logs` as "AI structured output rejected."

Features that use `suggested_actions` (PPDB/complaint chatbots, content assistant) still
reject the whole response on a non-whitelisted action, as a prompt-injection signal.

## AI Content Assistant

Route: `POST /admin/ai/content-assistant`

Controller: `App\Http\Controllers\Admin\AiContentAssistantController`

The admin assistant is available in the CMS content forms when `AI_FEATURE_CONTENT_ASSISTANT=true`.
Its model can be selected independently with `AI_MODEL_CONTENT`; the local
configuration uses `nvidia/nemotron-3-ultra-550b-a55b:free`.

Supported actions:

- `improve`: spelling, grammar, formality, and clarity in one suggestion.
- `suggest_titles`: three title alternatives.
- `meta_description`: one search description (maximum 155 characters).
- `suggest_alt_text`: one contextual alt-text suggestion; it never guesses image contents.

Every response can include warnings for ambiguous facts or possible personal
data. The admin compares the original and suggestion, then explicitly edits,
accepts, or rejects it; nothing is saved or published automatically.

The UI displays the original text and suggested text side by side. Suggestions are not automatically saved or published.

## AI Search

Route: `GET /cari?q=...`

Controller: `App\Http\Controllers\PublicSearchController`

Search always returns database results from grounded retrieval. When AI is available, it adds a short summary and normalized query. When AI fails or is disabled, the page still shows database results with a neutral note; the technical fallback reason is visible only in the admin AI usage audit, never to visitors.

## UI/UX Updates

- Added public search link to the navbar.
- Added feature-flagged public chatbot widget.
- Added admin AI content assistant panel.
- Improved admin shell styling, sidebar states, card polish, and mobile layout.
- Added chatbot and search styles using the official terracotta/plum/cream palette.

## Tests

Primary test file:

```text
tests/Feature/Ai/Phase8AiFeaturesTest.php
```

Coverage:

- Chatbot success with grounded source links.
- Chatbot fallback without provider call when no official source exists.
- AI search database fallback when provider fails.
- Admin content assistant authentication.
- Admin content assistant original-versus-suggestion response.
- Feature-specific model forwarding and structured-validation logging.

The live OpenRouter audit on 31 August 2026 used the configured free NVIDIA
model for all four actions. Three actions succeeded on the first pass and the
alt-text action succeeded on a retry; malformed or unsupported model output is
rejected safely and logged as an error.

The configured fallback is `deepseek/deepseek-v4-flash`, which is a paid model
according to its current OpenRouter pricing metadata. Set
`OPENROUTER_FALLBACK_MODEL=` when strict zero-cost operation is required; the
application will then use its non-AI fallback for transient provider failures.
