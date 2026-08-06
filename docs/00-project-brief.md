# Project Brief

## Product

Official website and CMS for **SD Negeri 1 Jatinom**, developed for a thesis project and real school use.

## Users

### Public visitors

- Read school information.
- Read news and announcements.
- View teachers, facilities, achievements, photos, and YouTube videos.
- Search information.
- Ask the school chatbot.
- Open PPDB information and registration.
- Submit criticism, suggestions, or complaints.

### Parents or guardians

- Understand PPDB requirements.
- Complete the standard PPDB form.
- Upload required documents securely.
- Review and submit the registration.
- Receive a registration number.
- Use the future PPDB chatbot foundation as an information assistant.

### Admin

- Manage all CMS content.
- Manage galleries.
- Manage PPDB periods and applicants.
- Print applicant records through the browser.
- Manage complaint tickets.
- Use AI assistance for content.
- Review AI usage logs.

There is one admin type only.

## Core Functional Scope

1. Public school website.
2. Single-admin CMS.
3. Photo gallery with optimized WebP images.
4. Video gallery using YouTube links only.
5. Standard PPDB form and administration.
6. Standard criticism, suggestion, and complaint form.
7. School information chatbot.
8. AI content assistant.
9. AI-assisted search.
10. PPDB chatbot active foundation.
11. Complaint chatbot active foundation.

## Primary Non-Functional Goals

- Shared-hosting compatible.
- Mobile friendly.
- Accessible.
- Secure for student data.
- Maintainable by one developer and one admin.
- Low infrastructure cost.
- Usable without AI.
- Fast enough on typical school internet connections.

## Explicit Constraints

- Laravel 13.
- `public_html` is the web root.
- Docker only for local development.
- No production Node.js runtime.
- No permanent queue worker.
- No video uploads.
- No server-side PDF library.
- No role and permission system.
- No direct AI database access.

## Academic Novelty

The thesis value comes from controlled integration of large language models for:

- Grounded school information assistance.
- CMS content improvement.
- AI-assisted search.
- Future conversational PPDB foundations.
- Future responsive complaint-analysis foundations.

The novelty is not “AI replaces the backend.” The novelty is a controlled human-in-the-loop design where Laravel remains authoritative.
