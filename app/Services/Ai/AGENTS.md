# AI Service Rules

These rules apply inside `app/Services/Ai/`.

- Read `docs/07-ai-integration.md`.
- All provider calls use the backend.
- All requests have a timeout.
- Models come from configuration.
- Never expose or log API keys.
- Never pass database credentials.
- Treat every model response as untrusted.
- Validate structured output against a schema.
- Map actions through a backend whitelist.
- Keep prompts in dedicated prompt classes or files.
- Keep feature-specific orchestration outside the low-level provider client.
- Minimize personal data.
- Redact sensitive logs.
- Every feature has a non-AI fallback.
- Public features require application rate limiting.
- Do not persist model-suggested data without normal validation.
- Do not generate or execute SQL.
- Do not directly change PPDB or complaint status.
- Use fakes in tests; do not call the real provider in the test suite.
