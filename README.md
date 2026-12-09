# SD Negeri 1 Jatinom: School Website, CMS and Online Admissions

The official website and content management system of SD Negeri 1 Jatinom, a public elementary school in Indonesia. It includes online student admission, a complaint service, and AI features that answer only from the school's own content.

**Live site:** [https://sdn1jatinom.sch.id/](https://sdn1jatinom.sch.id/)

**My role:** Sole developer on a freelance project for a real client. I built and deployed the whole application.

### Highlights

- **CMS for the school's admin:** pages, news, announcements, events, teachers and staff, facilities, achievements, downloads, a photo gallery (uploads are converted to WebP with thumbnails) and a YouTube video gallery.
- **Online student admission (PPDB)** with private storage for applicants' documents, email notifications and a tracking code for checking status. PPDB (*Penerimaan Peserta Didik Baru*) is the yearly new-student admission process at Indonesian public schools.
- **Complaint service:** reports can be anonymous. The reporter gets a ticket number and a private tracking code to follow the status.
- **Three AI features that work only from the school's content** (via OpenRouter): an information chatbot that answers from published content and links its sources, AI-assisted search on top of regular database search, and an admin writing assistant that shows the original text and the AI's suggestion side by side. Visitor input is masked before it is sent, AI output is validated before it is shown, and requests are rate-limited. With AI turned off, the site keeps working and the chatbot and search answer from the database.
- **1,158 automated tests** (PHPUnit). The app runs on cPanel shared hosting with no Node.js, Redis or queue worker in production.

**Stack:** Laravel 13 · PHP 8.3 · Blade + Bootstrap 5 · Vite · MySQL/MariaDB · OpenRouter · Docker (local development only) · Apache on cPanel shared hosting

### Screenshots

Taken from a local instance with demo content.

| Home page | School chatbot |
|---|---|
| ![Home page with the school name, hero and navigation](docs/screenshots/home.png) | ![Chatbot listing the school's facilities with source links to each facility page](docs/screenshots/chatbot.png) |
| **PPDB registration form** | **Admin content assistant** |
| ![PPDB registration form with the fill in, review and done steps](docs/screenshots/ppdb-form.png) | ![Original informal text next to the AI's corrected suggestion](docs/screenshots/admin-content-assistant.png) |

---

## Features

The interface is in Bahasa Indonesia. Source code, comments and most documentation are in English.

### Public website

- Home page with a hero carousel, quick links and the latest news, announcements and events.
- School pages (profile, history, vision and mission, organisation structure), news with categories, announcements, events, teachers and staff, facilities, achievements, downloads, photo albums, YouTube videos and a contact page.
- Site search, a privacy policy page, `sitemap.xml`, `robots.txt` and canonical URLs.
- A chat panel with three modes: school information (AI), PPDB registration and complaint submission. The PPDB and complaint modes go through the form one field at a time. The backend validates every answer, and no AI model is used in these two modes.

### Admin CMS

- One admin type with full access. There is no public registration: accounts are created with an Artisan command, and passwords can be reset by email or with one-time recovery codes.
- The dashboard puts new PPDB applications and complaints first.
- Image uploads are validated by MIME type, auto-oriented, resized to a target profile, converted to WebP, stripped of metadata and saved under a random filename with a thumbnail. The upload form shows accepted formats, ideal dimensions and size limits before upload.
- Videos are YouTube links only. The URL is validated and the video ID is extracted. No file uploads and no embed code are accepted, and the public player loads only when the visitor clicks.
- Site settings for school identity and contact details, plus home page hero slides.

### PPDB (student admission)

- Admission periods, with one period active at a time.
- Registration form, then review, consent and an explicit final submit. Drafts are kept in the visitor's session, so no account is needed.
- Required documents (family card and birth certificate) are stored on a private disk outside the web root. Admins open them through authenticated routes.
- Each submission gets a registration number and a private tracking code. The code is shown once and stored only as a SHA-256 hash.
- Admins can filter applicants, change status (each change is recorded in a history), and print an applicant record or a recap from the browser. There is no server-side PDF generation.
- The guardian receives an email on submission and on every status change. If an email fails, the submission or status change is still saved.
- Abandoned drafts and their documents are deleted by a daily scheduled job.

### Complaints

- Criticism, suggestions and complaints, sent anonymously or with a name. If the reporter chooses anonymous, the backend discards any identity details they typed.
- Categories and an optional attachment, which is stored privately.
- A ticket number and a private tracking code (stored as a hash) to check status.
- Admins change status through allowed transitions only, with a status history. Follow-up notes are stored separately, and the original report is never edited.
- Reporters who give an email address receive email updates.

### AI features

All AI calls go through the Laravel backend, so the OpenRouter API key never reaches the browser.

**School information chatbot**

- Retrieves matching records from published, public content only: pages, news, current announcements, events, public staff profiles, facilities, achievements, downloads, contact settings and the active PPDB period.
- Sends a small context to the model and shows the answer with source links. The links come from the database, not from the model.
- When no published content matches, the model receives no school facts, only a list of the site's public services, and is instructed not to state any facts about the school. If the AI is unavailable, the visitor is told the information is not on the website and is pointed to the school.
- Keeps the last three masked turns of the conversation, so follow-up questions work.
- Questions about PPDB or complaint status are pointed to the tracking pages. The chat never looks up personal data.

**AI-assisted search**

- Database results are always shown. When AI is available, it adds a short summary on top. Summaries are cached for six hours per query and content version.
- If the AI fails or is turned off, the page shows the same results with a neutral note.

**Content assistant (admin)**

- Improves a text (spelling, grammar, tone, clarity), suggests titles, writes a meta description or suggests alt text.
- Shows the original text and the suggestion side by side and flags possible personal data or unclear facts. Nothing is saved or published until the admin applies the suggestion.

**Safeguards**

- Visitor text sent to the chatbot and search is masked for national ID numbers (NIK), phone numbers and email addresses.
- Every response is checked against a JSON schema (required fields, maximum lengths, allowed values). Suggested actions are checked against a whitelist. Invalid output is discarded and replaced by a non-AI answer.
- Rate limits per feature and per session, a site-wide daily request budget, request timeouts and a limited number of retries.
- One setting (`AI_ENABLED`) turns all AI off. Each feature has its own flag and its own model setting.
- AI usage logs store metadata only (feature, model, tokens, latency, status), not prompts or answers. An admin page shows AI health and can run a live connection test.
- The AI has no database access. It cannot write records, decide admissions or change the status of an application or a complaint.

### Security and privacy

- HTTPS enforcement, HSTS, a Content Security Policy and other security headers.
- Rate limits on admin login, public forms, tracking lookups, the chatbot and search. PPDB and complaint forms also have a honeypot field to stop bots.
- Private files are stored outside `public_html/`, and tracking codes are stored only as hashes.
- A data-retention command. The retention periods are left empty for the school to set.

---

## Architecture

A server-rendered Laravel monolith.

```text
Browser
  -> Apache (public_html/ is the only public folder)
  -> Laravel routes -> Controllers -> Form Requests
  -> Actions / Services
  -> Eloquent (MySQL/MariaDB) · private file storage · OpenRouter
```

- Controllers stay thin. Validation lives in Form Requests, single business operations in `app/Actions`, and integrations and multi-model workflows in `app/Services` (`Ai`, `Media`, `Ppdb`, `Complaints`).
- Statuses and categories are PHP backed enums (`app/Enums`). AI requests and responses are typed DTOs (`app/Data/Ai`).
- The web root is `public_html/` instead of Laravel's default `public/`, and Vite builds into `public_html/build`. This matches the shared-hosting layout.

### URL map

Public URLs are in Bahasa Indonesia:

| URL | Page |
|---|---|
| `/` | Home |
| `/halaman` | School pages (profile, history, vision and mission, …) |
| `/berita` | News |
| `/pengumuman` | Announcements |
| `/agenda` | Events |
| `/guru-dan-staf` | Teachers and staff |
| `/fasilitas` | Facilities |
| `/prestasi` | Achievements |
| `/unduhan` | Downloads |
| `/galeri-foto`, `/galeri-video` | Photo and video galleries |
| `/kontak` | Contact |
| `/cari` | Search (AI summary when enabled) |
| `/ppdb`, `/ppdb/daftar`, `/ppdb/lacak` | PPDB information, registration form, status tracking |
| `/pengaduan`, `/pengaduan/kirim`, `/pengaduan/lacak` | Complaint information, form, status tracking |
| `/kebijakan-privasi` | Privacy policy |

Run `php artisan route:list` for the full list, including the chatbot endpoints and the admin routes.

---

## Running locally

### Requirements

- Docker and Docker Compose. The `app` container provides PHP 8.3 and Apache (with GD and WebP support), and the `database` container runs MariaDB 10.11. Node.js 22 runs in an optional `frontend` profile.
- Without Docker you need PHP 8.3+ with GD (WebP), Composer, Node.js 22+ and MySQL or MariaDB.

### Setup

```bash
# 1. Start the app and database containers
docker compose up -d app database

# 2. Install PHP dependencies
docker compose exec app composer install

# 3. Create .env and the application key
docker compose exec app cp .env.example .env
docker compose exec app php artisan key:generate

# 4. Create the tables
docker compose exec app php artisan migrate

# 5. Link public storage so uploaded images are served
docker compose exec app php artisan storage:link

# 6. Install frontend dependencies and build the assets
docker compose --profile frontend run --rm node npm ci
docker compose --profile frontend run --rm node npm run build

# 7. Create an admin account (you are asked for name, email and password)
docker compose exec app php artisan admin:create
```

Open http://localhost:8080 (the port is set by `APP_PORT`). To find the admin sign-in page, run `php artisan route:list --name=admin.login`.

Optional, for local development only:

```bash
# Baseline site settings and draft core pages (idempotent)
docker compose exec app php artisan school:initialize-baseline

# Demo content for browsing the public pages (refuses to run outside local/testing)
docker compose exec app php artisan demo:seed-public-visuals
```

> **Notes**
> - The database seeder creates no accounts and no default passwords. Every admin account is created with `admin:create`.
> - `migrate:fresh` and `docker compose down -v` delete your local database. Do not run them on data you want to keep.

### Configuration

All settings are documented in [`.env.example`](.env.example). For local development:

- AI is off by default (`AI_ENABLED=false`). To try the AI features, add your own OpenRouter key to `.env` and enable the `AI_FEATURE_*` flags you want. Without a key, or when the provider fails, the chatbot and search fall back to answers from the database.
- `MAIL_MAILER=log` writes outgoing email to the log instead of sending it.
- Production settings use [`.env.production.example`](.env.production.example) as a template. Real values belong only in the server's `.env`, never in the repository.

### Tests and checks

```bash
# Code style (Laravel Pint)
docker compose exec app ./vendor/bin/pint --test

# Full test suite
docker compose exec app php artisan test

# One test class
docker compose exec app php artisan test --filter=PpdbWorkflowTest

# Frontend build
docker compose --profile frontend run --rm node npm run build

# Route list
docker compose exec app php artisan route:list

# AI configuration check (add --live for one real OpenRouter request)
docker compose exec app php artisan ai:diagnose
```

The test suite always uses an in-memory SQLite database (set in `phpunit.xml`), so `RefreshDatabase` never touches your development database. The AI tests use a fake provider or faked HTTP responses.

---

## Deployment

Production runs on cPanel shared hosting with Apache:

- Only `public_html/` is publicly accessible. The Laravel application, `.env` and private uploads sit outside it.
- Assets are built before upload. Production needs no Node.js, Redis, queue worker, WebSockets or SSH access.
- It needs one cron entry for `php artisan schedule:run`, which runs the daily cleanup of abandoned PPDB drafts.
- `php artisan deployment:audit --production` checks shared-hosting, privacy, email and AI readiness before release.

See [docs/09-deployment.md](docs/09-deployment.md) and the operations runbook [docs/38-production-operations.md](docs/38-production-operations.md) (in Indonesian), which covers deployment, backup, restore, rollback, data retention and incident response.

---

## Documentation

| Document | Contents |
|---|---|
| [docs/01-architecture.md](docs/01-architecture.md) | Application layers and conventions |
| [docs/03-design-system.md](docs/03-design-system.md) | Visual direction, colour tokens, typography and components |
| [docs/09-deployment.md](docs/09-deployment.md) | Local Docker setup and shared-hosting layout |
| [docs/10-testing-and-review.md](docs/10-testing-and-review.md) | Required checks and review format |
| [docs/28-public-directories.md](docs/28-public-directories.md) | Public pages for teachers, facilities, achievements and downloads |
| [docs/29-public-contact.md](docs/29-public-contact.md) | Contact page built from site settings |
| [docs/31-ai-security-and-privacy.md](docs/31-ai-security-and-privacy.md) | AI security and privacy rules |
| [docs/32-phase8-ai-features.md](docs/32-phase8-ai-features.md) | School chatbot, content assistant and AI search |
| [docs/33-standard-ppdb.md](docs/33-standard-ppdb.md) | PPDB workflow and data model |
| [docs/34-standard-complaints.md](docs/34-standard-complaints.md) | Complaint workflow and data model |
| [docs/38-production-operations.md](docs/38-production-operations.md) | Deployment, backup, restore, rollback, retention and incident response |

---

## Author

**Obietama Ilham Rafsanjani**

- GitHub: [github.com/obietamawork](https://github.com/obietamawork)
- LinkedIn: [linkedin.com/in/obietama-ilham-rafsanjani-53bba31b8](https://www.linkedin.com/in/obietama-ilham-rafsanjani-53bba31b8)
