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

Phase 9 PPDB and complaint chatbot foundations are still deferred until the standard PPDB and complaint workflows are complete.

## Public Chatbot

Route: `POST /chatbot/sekolah`

Controller: `App\Http\Controllers\PublicSchoolChatbotController`

Service flow:

```text
Question
-> GroundedContentRetrievalService searches published official content
-> SchoolChatbotService sends small context to AiManager
-> AiManager validates structured JSON and allowed actions
-> JSON response returns answer, fallback flag, and source links
```

The chatbot never reads private documents, never decides PPDB status, and never changes complaint status.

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

## AI Content Assistant

Route: `POST /admin/ai/content-assistant`

Controller: `App\Http\Controllers\Admin\AiContentAssistantController`

The admin assistant is available in the Page and Post forms when `AI_FEATURE_CONTENT_ASSISTANT=true`.

Supported actions:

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
- Suggest alt text.

The UI displays the original text and suggested text side by side. Suggestions are not automatically saved or published.

## AI Search

Route: `GET /cari?q=...`

Controller: `App\Http\Controllers\PublicSearchController`

Search always returns database results from grounded retrieval. When AI is available, it adds a short summary and normalized query. When AI fails or is disabled, the page still shows database results.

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
