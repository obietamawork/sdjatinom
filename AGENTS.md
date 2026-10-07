# AGENTS.md

## Purpose

This file is the mandatory operating guide for every coding agent working on the **SD Negeri 1 Jatinom** website.

Before changing code, the agent must read:

1. This file.
2. `docs/00-project-brief.md`.
3. `docs/02-development-roadmap.md`.
4. The feature document related to the requested task.
5. The nearest nested `AGENTS.md` inside the target folder, if present.

The agent must not implement the entire project in one task.

---

## Project Baseline

- Framework: Laravel 13.x.
- PHP: 8.3 or newer supported by Laravel 13.
- Frontend: Blade, Bootstrap 5, Alpine.js when useful, Vite.
- Icons: Font Awesome Free.
- Database: MySQL or MariaDB.
- Local development: Docker Compose.
- Production: shared hosting with Apache.
- Public web root: `public_html/`.
- Administrator model: one admin type only.
- AI provider: OpenRouter through the Laravel backend.
- Main language for UI: Bahasa Indonesia.
- Source-code naming: English.

Do not introduce CodeIgniter, native-PHP architecture, a JavaScript SPA, Redis, WebSockets, permanent queue workers, or additional infrastructure unless the user explicitly changes the architecture.

---

## Source of Truth

When documents conflict, use this order:

1. The user's latest explicit instruction.
2. Root `AGENTS.md`.
3. The relevant nested `AGENTS.md`.
4. The relevant document under `docs/`.
5. Existing code and tests.
6. Framework conventions.

Report conflicts instead of silently choosing an unsafe interpretation.

---

## Scope Control

The agent must:

- Work only on the requested phase or feature.
- Inspect existing code before creating files.
- Reuse existing project conventions.
- Avoid modifying unrelated files.
- Avoid speculative tables, folders, packages, and abstractions.
- Avoid implementing future roadmap phases early.
- Treat new unrequested features as out of scope.
- Keep the application usable without AI.
- Prefer a stable foundation over feature quantity.

The following remain future work unless specifically requested:

- Full conversational PPDB data entry.
- Full conversational complaint submission.
- OCR.
- AI admission decisions.
- Direct AI database writes.
- Voice chatbot.
- WhatsApp integration.
- Dapodik integration.
- Payment integration.
- Multi-admin roles.
- Mobile application.
- Server-side PDF generation.
- Video upload to shared hosting.

---

## Required Execution Workflow

### Before editing

1. Read the relevant documents.
2. Inspect the repository tree.
3. Inspect related migrations, models, routes, requests, services, views, and tests.
4. Confirm the current roadmap phase.
5. Identify the smallest coherent change.
6. Check whether a dependency is truly needed.
7. State assumptions in the task report.

Do not assume a route, table, package, class, environment variable, or feature exists.

### While editing

- Keep controllers thin.
- Use Form Requests for important validation.
- Put business workflows in Actions or focused Services.
- Use Eloquent for ordinary data access.
- Use typed DTOs for structured AI responses.
- Use PHP backed enums for stable statuses.
- Use transactions for multi-record or file-and-database operations.
- Add or update tests with the implementation.
- Keep user-facing messages in Bahasa Indonesia.
- Do not expose secrets or private storage paths.
- **Todo persistence**: user interruptions append or adjust active todos. They must not silently discard unfinished todos. After interruption, resume unfinished work unless explicitly cancelled.

### After editing

Run the checks relevant to the change:

```bash
./vendor/bin/pint --test
php artisan test
npm run build
```

Also run when applicable:

```bash
php artisan route:list
php artisan migrate:fresh --seed
php artisan migrate:rollback
```

If a command cannot be run, explain exactly why.

The final work report must include:

- Summary.
- Files changed.
- Database changes.
- Commands executed.
- Tests passed or failed.
- Remaining risks.
- Manual verification still required.
- Roadmap checkbox updates.

---

## Architecture Rules

Use Laravel conventions first.

Recommended responsibilities:

- Controller: request/response orchestration only.
- Form Request: authorization and server-side validation.
- Action: one explicit business operation.
- Service: external integrations or multi-model workflows.
- Model: relationships, casts, scopes, and ordinary persistence behavior.
- DTO: validated structured data crossing service boundaries.
- Enum: statuses and finite categories.
- View: presentation only.

Avoid:

- Fat controllers.
- Queries in Blade.
- OpenRouter calls in controllers.
- Prompts embedded in views.
- Repository classes for every model.
- Interfaces without a replacement need.
- Generic “Manager”, “Helper”, or “Utility” classes with unrelated responsibilities.
- Direct use of `env()` outside configuration files.
- Changes inside `vendor/`.

---

## Shared Hosting Rules

Production must work without Docker.

The application must not require:

- Node.js at runtime.
- Redis.
- Supervisor.
- WebSockets.
- Octane.
- Reverb.
- Headless Chromium.
- Puppeteer.
- A permanent queue worker.
- Root server access.

Only `public_html/` is publicly accessible.

Private files, especially PPDB documents and sensitive complaint attachments, must remain outside `public_html/`.

Use relative paths and Laravel filesystem configuration. Never hard-code an account-specific hosting path.

---

## Docker Rules

Docker is for local development only.

Default running services should be limited to:

- `app`: PHP and Apache.
- `database`: MySQL or MariaDB.

Node may run under an optional profile.

Requirements:

- Apache document root: `/var/www/html/public_html`.
- Xdebug disabled by default.
- `vendor/` and `node_modules/` may use named volumes when bind mounts are slow.
- Repository should be stored in the WSL filesystem when using Windows and WSL2.
- GD must support JPEG, PNG, and WebP.
- Local architecture must resemble shared hosting production.

Do not add containers unless the feature genuinely needs them.

---

## Public Path Rules

The Laravel public directory is `public_html/`.

Required behavior:

- `bootstrap/app.php` sets the public path to `public_html`.
- Vite builds to `public_html/build`.
- Apache serves `public_html`.
- The Laravel application remains outside `public_html`.
- No second `public/` directory is created.

---

## Authentication Rules

There is only one authenticated user type: `Admin`.

Do not add:

- Roles.
- Permissions.
- Role columns.
- Permission packages.
- Public registration.
- Multi-level admin menus.

The admin can access all CMS modules.

---

## Media Rules

Photo and video galleries are separate media types.

### Images

Every image upload UI must show before upload:

- Accepted input formats.
- Ideal dimensions.
- Ideal aspect ratio.
- Minimum dimensions when applicable.
- Maximum file size.
- Notice that the image will be compressed.
- Notice that the image will be converted to WebP.
- Preview and likely cropping behavior.

All CMS content images must:

- Be validated by MIME type.
- Be auto-oriented.
- Be resized to fit the target profile — downscaled if larger than the maximum, upscaled if smaller than the minimum. Uploads are never rejected for being too small; the system adjusts the image instead.
- Be converted to WebP.
- Generate a thumbnail.
- Use a random or UUID filename.
- Remove unnecessary metadata.
- Clean up replaced or failed files.
- Store alt text when informative.

Read `docs/04-media-management.md` and `app/Services/Media/AGENTS.md`.

### Videos

Videos must be hosted on YouTube.

The CMS stores:

- Title.
- Validated YouTube URL.
- Extracted video ID.
- Optional description and date.

Do not accept file uploads, raw iframe HTML, or arbitrary embed code.

---

## PPDB Rules

PPDB has two flows:

1. Standard page and form: complete implementation and primary flow.
2. Chatbot PPDB: active foundation only, implemented in the final roadmap phase.

The standard flow must include:

- Period information.
- Server-side validation.
- Private document upload.
- Review.
- Consent.
- Explicit final submit.
- Registration number.
- Admin status management.
- Browser-based print view.

Export uses HTML print views and `window.print()`. Do not add server-side PDF dependencies.

AI must never decide admission status.

Read `docs/05-ppdb.md` and `app/Services/Ppdb/AGENTS.md`.

---

## Complaint Rules

Complaints also have two flows:

1. Standard complaint form: complete implementation.
2. Complaint chatbot: active foundation only, implemented last.

The standard form must support:

- Anonymous submission.
- Optional identity/contact.
- Category.
- Chronology.
- Ticket number.
- Admin status and follow-up.

AI analysis is advisory and stored separately from the original report.

Read `docs/06-complaints.md` and `app/Services/Complaints/AGENTS.md`.

---

## AI Rules

All OpenRouter requests go through the backend.

AI must not:

- Receive application secrets.
- Receive database credentials.
- Generate or execute SQL.
- Select database columns dynamically.
- Directly write unvalidated values.
- Publish CMS content automatically.
- Decide PPDB acceptance.
- Declare a person guilty.
- Change administrative statuses.
- Become the only path to core information.

Every AI feature requires:

- Configurable model.
- Timeout.
- Rate limit.
- Length limits.
- Error handling.
- Non-AI fallback.
- Structured schema validation when JSON is expected.
- Whitelisted actions.
- Minimal personal data.
- Usage logging without sensitive content.

Read `docs/07-ai-integration.md` and `app/Services/Ai/AGENTS.md`.

---

## UI and Design Rules

The official visual direction ("Buku Tulis" — ink, paper, and the exercise-book
margin rule as the signature structural device):

- Ink Navy (headings, nav, admin chrome).
- Margin Red (single signature accent — CTAs, rules, active states).
- Brass (achievements/official marks only).
- Paper / Paper Raised (backgrounds and surfaces).
- Sharp geometry (2px radius), bordered rather than shadowed.

See `docs/03-design-system.md` for the full token list and component rules.

The design must be:

- Warm.
- Modern.
- Premium.
- Educational.
- Clean.
- Friendly.
- Professional.
- Not childish.
- Not dominated by green or blue.

Use Font Awesome Free bundled through Vite.

Accessibility target: WCAG 2.2 Level AA.

Read `docs/03-design-system.md` and `resources/views/AGENTS.md`.

---

## Testing and Review

A feature is not done only because it renders.

It must have:

- Validation tests.
- Authorization tests when relevant.
- Happy-path tests.
- Failure-path tests.
- File cleanup tests for media.
- AI fallback tests for AI features.
- Mobile and accessibility manual checks for UI work.

Use the review format in `docs/10-testing-and-review.md`.

---

## Definition of Done

A task is complete only when:

- It stays inside the requested scope.
- It respects the roadmap phase.
- It follows Laravel conventions.
- It works with `public_html`.
- It remains shared-hosting compatible.
- Server-side validation exists.
- Security and privacy rules are followed.
- Relevant tests exist and pass.
- Formatting passes.
- Frontend build passes when frontend files changed.
- Documentation and roadmap status are updated.
- No critical known issue remains hidden.
