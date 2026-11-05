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
- [x] Responsive review (desktop, tablet, and narrow mobile layouts verified).
- [x] Accessibility review (landmarks, heading order, image alternatives, and keyboard entry points verified).

> Final responsive review, accessibility review, and visual acceptance are recorded in `docs/36-phase4c-final-review.md`.

## Phase 4C — Final UI Review

- [x] Public layout visual review.
- [x] Admin layout visual review.
- [x] Responsive overflow and hero stacking review.
- [x] Official school logo integration.
- [x] Compact document titles and favicon integration.
- [x] Site settings form completion review.
- [x] Browser route sweep and accessibility smoke checks.

> **Phase 4C selesai.**
> Detail viewport, route, logo, title, and accessibility verification ada di `docs/36-phase4c-final-review.md`.

## Phase 5 — Standard PPDB

- [x] PPDB periods.
- [x] Public information page.
- [x] Registration form.
- [x] Server-side validation.
- [x] Draft support if approved.
- [x] Private document uploads.
- [x] Review screen.
- [x] Consent.
- [x] Explicit final submission.
- [x] Registration number.
- [x] Admin applicant management.
- [x] Status history.
- [x] Applicant browser print.
- [x] Recap browser print.
- [x] Public status tracking with private tracking code.

> **Phase 5 selesai.**
> Alur PPDB standar, penyimpanan dokumen privat, pengelolaan admin, riwayat status, dan tampilan cetak berbasis browser sudah terimplementasi dan teruji.

## Phase 6 — Standard Complaints

- [x] Public information page.
- [x] Standard form.
- [x] Anonymous submission.
- [x] Optional contact details.
- [x] Ticket number.
- [x] Admin list and detail.
- [x] Status changes.
- [x] Follow-up history.
- [x] Private attachments if approved.
- [x] Public status tracking with private tracking code.

> **Phase 6 selesai.**
> Alur kritik, saran, dan pengaduan standar, tiket, lampiran privat, pengelolaan admin, serta riwayat tindak lanjut sudah terimplementasi dan teruji.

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
> Phase 5 and Phase 6 are complete.
>
> Phase 7 and Phase 8 form the main AI track.
>
> Phase 9 is complete as the final PPDB and complaint chatbot-foundation track.
>
> Phase 9 must not begin until the corresponding Phase 5 and Phase 6 workflows are complete.
>
> Final Phase 4 responsive, accessibility, public UI/UX, and admin UI/UX review are complete. See `docs/36-phase4c-final-review.md`.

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
> Menu percakapan terpadu dan routing tool deterministik untuk PPDB/pengaduan juga sudah teruji tanpa memanggil provider AI. PPDB dapat diselesaikan di chat sampai unggah dokumen privat, persetujuan, dan pengiriman; pengaduan sampai pembuatan tiket setelah konfirmasi.
>
> Workflow standar Phase 5 dan Phase 6 sudah selesai; fondasi chatbot Phase 9 juga sudah selesai dan teruji.

## Phase 9 — Final Chatbot Foundations

### PPDB chatbot foundation

- [x] Feature flag.
- [x] Chat widget.
- [x] Conversation session.
- [x] FAQ responses.
- [x] Suggested actions.
- [x] Link to standard form.
- [x] State-machine contract.
- [x] Structured response schema.
- [x] Invalid-action rejection.
- [x] Fallback.

### Complaint chatbot foundation

- [x] Feature flag.
- [x] Chat widget.
- [x] Conversation session.
- [x] Process explanation.
- [x] Anonymous/contact choices.
- [x] Safe transition from information mode to the complaint backend tool.
- [x] State-machine contract.
- [x] Structured response schema.
- [x] Invalid-action rejection.
- [x] Fallback.

> **Phase 9 selesai.**
> Kedua fondasi chatbot memiliki state machine milik backend, sesi terbatas dan teredaksi, respons terstruktur, whitelist aksi khusus fitur, pemilihan tool percakapan, rate limit, serta fallback non-AI. Detail implementasi dan verifikasi ada di `docs/35-phase9-chatbot-foundations.md`.

## Phase 10 — Guided PPDB Chat Entry

- [x] Dedicated PPDB entry endpoint and feature-safe action whitelist.
- [x] One-field-at-a-time backend validation.
- [x] Server-session draft state without AI identity parsing.
- [x] Masked review and explicit confirmation.
- [x] Sequential private document upload inside the conversation panel.
- [x] Consent and a separate explicit final-submission action.
- [x] Registration number and private tracking token after successful submission.
- [x] No AI admission decision or direct AI database write.

> **Phase 10 selesai.** Pengisian data, unggah dokumen privat, review, consent,
> dan final submit dapat diselesaikan melalui chatbot global. Seluruh mutasi tetap
> dijalankan oleh action backend tervalidasi setelah konfirmasi pengguna; AI tidak
> menerima data pribadi atau memutuskan penerimaan.

## Phase 11 — Guided Complaint Chat Submission

- [x] Dedicated complaint-entry endpoint and action whitelist.
- [x] Anonymous or identified report choice enforced by the backend.
- [x] One-field-at-a-time validation without an AI model call.
- [x] Server-session working data and explicit review confirmation.
- [x] Existing transactional ticket, tracking, history, and email workflow reused.
- [x] No chat attachment, automatic status change, guilt decision, or outside contact.

> **Phase 11 selesai.** Tiket pengaduan hanya dibuat setelah pengguna memilih
> konfirmasi eksplisit. Lampiran tetap memakai formulir standar dan keputusan
> tindak lanjut tetap menjadi kewenangan admin sekolah.

## Phase Completion Rule

A phase is complete only when:

- Relevant tests pass.
- Pint passes.
- Frontend build passes when applicable.
- Documentation reflects implementation.
- No critical security issue remains.
- The user has not requested deferred work within the phase.

## Post-roadmap Release Hardening

- [x] Composer security advisories resolved.
- [x] Resend SMTP notification flow for PPDB and identified complaints.
- [x] Email failure fallback that does not roll back core submissions or status changes.
- [x] Verified baseline site settings and core-page drafts initialized idempotently.
- [x] PPDB and complaint chatbot feature flags enabled.
- [x] Production environment template added without secrets.
- [x] Shared-hosting deployment audit command added.
- [x] HTTPS enforcement and browser security headers added.
- [x] Localized production error pages added.
- [x] Admin profile management and Resend password recovery added.
- [x] AI usage audit dashboard added without prompt, response, or session content.
- [x] Privacy page, canonical URLs, robots, sitemap, and valid favicon added.
- [x] Guarded data-retention mechanism added without invented default durations.
- [x] Backup, restore, rollback, deployment, and incident runbook added.

## Post-launch Audit Fixes (2026-11-02)

- [x] Admin dashboard shows the PPDB and complaint queue first, linked to filtered lists.
- [x] Admin page list no longer presents draft paths as live URLs; offers preview instead.
- [x] Public complaint, PPDB, and school-chatbot submissions are rate limited.
- [x] Complaint and PPDB forms reject bots through a hidden honeypot field.
- [x] Abandoned PPDB drafts and their private documents are pruned daily (`model:prune`, cPanel cron).
- [x] `deployment:audit` warns when PPDB/complaint chatbots use a `:free` OpenRouter model.
- [x] Homepage quick links and footer include PPDB and complaints; closing CTA heading is visible.
- [x] Homepage carousel has a pause control and respects reduced motion after hover.
- [x] Empty states hide self-links and blank notes; filtered staff view has a clear title.
- [x] Footer heading levels fixed; gallery pages have their own meta descriptions.
- [x] `.htaccess` hides `X-Powered-By` and compresses HTML.
- [ ] Redeploy the current build to production (production still runs a pre-`1d66c95` build).
- [ ] Owner: add the cPanel cron entry for `schedule:run` (see `docs/40-cpanel-rumahweb-deploy.md`).

## AI Production Hardening (2026-11-05)

- [x] Global kill switch, per-feature model, and daily request budget in `AiManager`.
- [x] Model reasoning off by default (`AI_REASONING_ENABLED`).
- [x] Visitor NIK/phone/email redacted before school chatbot and AI search calls.
- [x] School chatbot conversation memory (3 redacted turns) and follow-up retrieval.
- [x] AI search summary cache and `/cari` throttle.
- [x] Content assistant output budgets; unused action field removed.
- [x] PPDB/complaint status questions point to tracking pages.
- [x] Admin AI status card and live connection test (no SSH needed).
- [x] Live evaluation with `deepseek/deepseek-v4.1-flash-1017` documented in docs/32.
- [ ] Owner: update server `.env` model lines and run **Tes Koneksi AI** after deploy.

Live production delivery still requires the real HTTPS domain, Resend API key,
verified sender domain/address, and production database credentials. These values
must be placed directly in the server `.env`, never committed to the repository.
