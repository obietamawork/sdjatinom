# Development Roadmap

Agents must update checkboxes only after the corresponding work is verified.

Do not start a later phase unless the user explicitly requests it or all blocking items are complete.

## Phase 1 — Technical Foundation

- [x] Install Laravel 13.
- [x] Configure PHP 8.3+.
- [x] Replace Laravel public path with `public_html`.
- [x] Configure Vite output to `public_html/build`.
- [x] Create minimal Docker Compose.
- [x] Configure Apache document root.
- [x] Enable GD with WebP.
- [x] Configure MySQL or MariaDB.
- [x] Create `.env.example`.
- [x] Configure Indonesian locale.
- [x] Implement one-admin authentication.
- [x] Create base public and admin layouts.
- [x] Install Bootstrap and Font Awesome Free.
- [x] Add Pint and test commands.
- [x] Add a homepage smoke test.

## Phase 2 — Core CMS

- [x] Dashboard.
- [x] School pages.
- [x] Posts and categories.
- [x] Announcements.
- [x] Agendas.
- [x] Teachers and staff.
- [x] Facilities.
- [x] Achievements.
- [x] Downloads.
- [x] Site settings.

## Phase 3 — Media

- [x] Central media configuration.
- [x] Reusable image-upload guidance component.
- [x] WebP image optimization service.
- [x] Thumbnail generation.
- [x] Alt-text validation.
- [x] Gallery albums.
- [x] Photo gallery CMS.
- [x] Public photo gallery.
- [x] YouTube URL parser.
- [x] Video gallery CMS.
- [x] Public click-to-load video gallery.

## Phase 4 — Public Website

- [x] Homepage sections.
- [x] Profile and history.
- [x] Vision and mission.
- [x] School structure.
- [x] News and articles.
- [x] Announcements.
- [x] Agendas.
- [x] Teachers.
- [x] Facilities.
- [x] Achievements.
- [x] Downloads.
- [x] Contact.
- [ ] Responsive review (visual pending user approval).
- [ ] Accessibility review (visual pending user approval).

> Final responsive review, accessibility review, and visual acceptance are deferred to Phase 4C.

## Phase 5 — Standard PPDB

- [ ] PPDB periods.
- [ ] Public information page.
- [ ] Registration form.
- [ ] Server-side validation.
- [ ] Draft support if approved.
- [ ] Private document uploads.
- [ ] Review screen.
- [ ] Consent.
- [ ] Explicit final submission.
- [ ] Registration number.
- [ ] Admin applicant management.
- [ ] Status history.
- [ ] Applicant browser print.
- [ ] Recap browser print.

## Phase 6 — Standard Complaints

- [ ] Public information page.
- [ ] Standard form.
- [ ] Anonymous submission.
- [ ] Optional contact details.
- [ ] Ticket number.
- [ ] Admin list and detail.
- [ ] Status changes.
- [ ] Follow-up history.
- [ ] Private attachments if approved.

## Phase 7 — Main AI Infrastructure

- [x] AI provider contract.
- [x] OpenRouter service.
- [x] Configurable models.
- [x] Timeouts.
- [x] Limited retries for safe transient failures.
- [x] Structured-output validation.
- [x] Action whitelist.
- [x] Rate limiting.
- [x] Usage logging.
- [x] Feature flags.
- [x] Non-AI fallback behavior.
- [x] AI service tests using fakes.

> **Phase 7 selesai.**
> Live OpenRouter smoke test lulus menggunakan primary model.
>
> Phase 5 and Phase 6 are intentionally deferred by user instruction.
>
> Phase 7 and Phase 8 form the main AI track.
>
> Phase 5, Phase 6, and Phase 9 form the PPDB and complaint service track.
>
> Phase 9 must not begin until the corresponding Phase 5 and Phase 6 workflows are complete.
>
> Final Phase 4 responsive, accessibility, public UI/UX, and admin UI/UX review are deferred until a stronger visual-review agent is used.

## Phase 8 — Main AI Features

- [x] School information chatbot.
- [x] Grounded content retrieval.
- [x] Source links.
- [x] AI content assistant.
- [x] Original-versus-suggestion comparison.
- [x] AI-assisted search.
- [x] Database search fallback.
- [x] Thesis evaluation logging.

> **Phase 8 selesai.**
> Chatbot informasi sekolah, retrieval konten resmi, tautan sumber, asisten konten admin, pencarian AI, fallback database, dan logging evaluasi melalui `ai_usage_logs` sudah terimplementasi dan teruji.
>
> Phase 9 tetap belum dimulai karena Phase 5 dan Phase 6 masih ditunda.

## Phase 9 — Final Chatbot Foundations

### PPDB chatbot foundation

- [ ] Feature flag.
- [ ] Chat widget.
- [ ] Conversation session.
- [ ] FAQ responses.
- [ ] Suggested actions.
- [ ] Link to standard form.
- [ ] State-machine contract.
- [ ] Structured response schema.
- [ ] Invalid-action rejection.
- [ ] Fallback.

### Complaint chatbot foundation

- [ ] Feature flag.
- [ ] Chat widget.
- [ ] Conversation session.
- [ ] Process explanation.
- [ ] Anonymous/contact choices.
- [ ] Link to standard form.
- [ ] State-machine contract.
- [ ] Structured response schema.
- [ ] Invalid-action rejection.
- [ ] Fallback.

## Phase Completion Rule

A phase is complete only when:

- Relevant tests pass.
- Pint passes.
- Frontend build passes when applicable.
- Documentation reflects implementation.
- No critical security issue remains.
- The user has not requested deferred work within the phase.
