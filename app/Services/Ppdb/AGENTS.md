# PPDB Service Rules

These rules apply inside `app/Services/Ppdb/`.

- Read `docs/05-ppdb.md`.
- Standard form is the primary workflow.
- Store documents privately.
- Validate every field on the backend.
- Use transactions for final submission and history.
- Require review and explicit final submit.
- Store consent version and timestamp.
- Generate a registration number through backend logic.
- Only admin changes administrative status.
- Use browser HTML print views, not a server PDF library.
- Do not send documents to AI.
- Chatbot work is foundation-only until the final roadmap phase.
- Future AI suggestions use field and action whitelists.
- AI must never decide acceptance or rejection.
- Tests must cover period status, validation, consent, submission, private documents, status history, and print authorization.
