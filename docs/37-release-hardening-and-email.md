# Release Hardening and Resend Email

## Scope completed

- Updated the vulnerable Composer transitive dependencies.
- Added Resend SMTP notifications for PPDB and identified complaints.
- Kept all notification sending synchronous and shared-hosting compatible.
- Added failure handling so an email transport error never rolls back a valid
  submission or administrative status change.
- Initialized verified identity settings and four core pages as unpublished drafts.
- Enabled the PPDB and complaint chatbot foundations.
- Added `.env.production.example` and `deployment:audit`.
- Added security headers, HTTPS enforcement, localized error pages, privacy/SEO
  endpoints, account recovery, admin AI-usage audit, and a valid logo favicon.
- Added a guarded retention command and shared-hosting operations runbook. Retention
  durations intentionally remain unset until the school approves them.

## Email events

| Event | Recipient | Minimal content |
|---|---|---|
| PPDB submitted | Valid guardian email | Registration number, tracking code, tracking link |
| PPDB status changed | Valid guardian email | Registration number, status, tracking link |
| Identified complaint submitted | Optional valid reporter email | Ticket number, tracking code, tracking link |
| Identified complaint status changed | Optional valid reporter email | Ticket number, status, tracking link |

Anonymous complaints do not send email. Sensitive PPDB fields, private documents,
complaint identity, chronology, and attachments are excluded from every message.
Failure logs contain only the internal record ID, notification type, and exception
class; they do not contain the recipient address or message content.

## Production activation

1. Verify the sending domain in Resend.
2. Create a restricted Resend API key.
3. Fill the production `.env` from `.env.production.example`.
4. Run `php artisan optimize:clear`, migrations, baseline initialization, and build.
5. Run `php artisan deployment:audit --production`.
6. Send one PPDB and one identified complaint smoke test to an address controlled by
   the school, then verify both submission and status-update emails in Resend logs.

No live email was sent during development because a real Resend API key and verified
sender domain were not supplied to the workspace.

## Content boundary

The baseline command fills only values already verified by the project: official
school name, compact name, website description, and footer identity. Address,
principal, phone, official email, office hours, social links, staff, achievements,
news, and historical facts remain for administrator verification. The four core
pages are drafts and must not be published until that review is complete.
