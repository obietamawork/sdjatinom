# Phase 9 Chatbot Foundations

## Status

Phase 9 is complete. The PPDB and complaint chatbot foundations are active only through their respective feature flags and remain optional enhancements to the standard forms.

## Implemented Scope

The public experience now uses one global chatbot panel. Its menu selects school
information, PPDB registration, or complaint submission as conversation modes;
the menu contains buttons rather than direct page links. The existing foundation
endpoints remain available behind the backend workflows.

Both foundations include:

- A public Blade widget using the Buku Tulis design system.
- A server-owned state machine and feature-specific action whitelist.
- A bounded session containing at most eight redacted conversation turns.
- Form Request validation with a 500-character message limit.
- Structured response DTOs and schema validation for model output.
- Public endpoint throttling and feature-level AI rate limits.
- Deterministic answers and suggested actions for the core workflow.
- Explicit confirmation before any draft, ticket, consent, or final submission.
- A safe non-AI fallback when the feature, provider, schema, or suggested action fails.

The PPDB assistant answers requirements, schedule, process, and document-readiness questions from the active PPDB period. Its deterministic entry tool collects validated applicant and guardian fields one at a time, masks sensitive values in review, stores required documents privately, presents consent, and submits through the existing transaction only after final confirmation. The complaint assistant explains anonymous or identified submission and its deterministic entry tool creates a ticket only after explicit confirmation.

## Safety Boundaries

- Information mode does not collect applicant data, PPDB documents, complaint chronology, or attachments; it switches to a dedicated transactional tool first.
- The PPDB entry tool accepts validated text fields and the two required document types. Documents are validated in sequence, stored privately, and never sent to AI.
- The complaint-submission tool never calls AI. It stores validated text temporarily in the server session, accepts no attachment, and creates a ticket only after explicit confirmation.
- Sensitive patterns are redacted before they enter the session or provider request.
- Model-suggested actions must pass both the global whitelist and the feature-specific whitelist.
- AI cannot write PPDB or complaint records, submit forms, change statuses, decide admission, or declare guilt. Only explicit user actions can invoke the whitelisted backend draft/submission tools.
- Cross-feature, unknown, duplicated, and out-of-state actions are rejected or replaced with a controlled fallback.
- Core PPDB and complaint workflows remain fully usable when AI is disabled.

## Configuration

```env
AI_FEATURE_PPDB_CHATBOT=true
AI_FEATURE_COMPLAINT_CHATBOT=true
AI_MODEL_PPDB=
AI_MODEL_COMPLAINT=
```

Both foundation widgets are enabled in the current development environment and
production template. The deterministic widget actions still provide the primary
guidance when the master AI integration is unavailable. Free-text questions use
OpenRouter only when both the master AI switch and the matching feature flag are enabled.

## Public Endpoints

```text
POST /chatbot/ppdb
POST /chatbot/pengaduan
POST /chatbot/ppdb/isi
POST /chatbot/pengaduan/isi
```

Each request accepts exactly one of `message` or `action`. Validation failures are rendered as JSON for the chatbot paths.

## Verification

- Phase 9 focused suite: 42 tests, 159 assertions.
- Full AI feature and safety suites: 171 tests, 446 assertions.
- Guided complaint entry suite: 5 tests, 35 assertions.
- Combined complaint and Phase 9 suite: 43 tests, 214 assertions.
- Full regression (SQLite test database, MariaDB development data preserved): 1,082 tests, 2,865 assertions.
- `migrate:fresh --seed`: passed.
- `migrate:rollback`: passed.
- Pint: passed.
- Vite production build: passed.
- Browser QA: the global menu contains three conversation tools and no direct page links; natural PPDB and complaint intents switch to the matching backend tool. Both public pages render only the single global chatbot. Cancellation was exercised without storing fictitious applicants or tickets.

## Guided PPDB data entry

The endpoint `POST /chatbot/ppdb/isi` uses a dedicated action whitelist and
per-field backend validation. It creates a `draft` applicant only after the user
confirms the masked summary, accepts only the expected Kartu Keluarga and Akta
Kelahiran upload in sequence, and stores both outside `public_html`. After the
consent statement is shown, a separate whitelisted submit action invokes the
existing transaction to create the registration number, tracking token, consent,
and initial status history. AI is never called for personal data or documents.

## Guided complaint submission

The endpoint `POST /chatbot/pengaduan/isi` uses a separate action whitelist and
one-field-at-a-time backend validation. Anonymous reports automatically discard
identity and contact. Identified reports require a name and may include an email.
The endpoint does not accept attachments and does not call OpenRouter. Only the
explicit confirmation action invokes the existing transactional submission action,
issues a private tracking token, creates the initial status history, and sends the
same optional Resend notification used by the standard form.

## Deferred Work

OCR, voice, direct AI database writes, AI admission decisions, and automatic
complaint status changes remain out of scope. Conversational entry is limited to
the deterministic validated workflows described above.
