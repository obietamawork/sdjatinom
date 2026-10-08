# Standard PPDB Implementation

## Status

Phase 5 is complete.

Implemented:

- PPDB period management with one active period at a time.
- Public information, registration, review, consent, final submission, and success pages.
- Session-scoped drafts without a separate public account.
- Private Kartu Keluarga and Akta Kelahiran uploads.
- Deterministic registration numbers after final submission.
- Public status tracking with one private tracking code (format `PPDB-XXXX-XXXX-XXXX-XXXX`, case/space/hyphen insensitive) shown once on the success page.
- Admin applicant list, detail, filters, status transitions, and history.
- Authenticated private-document downloads.
- Applicant and recap HTML print views using `window.print()`.

The PPDB chatbot is not part of this phase and remains scoped to Phase 9.

## Public Workflow

```text
GET /ppdb
-> GET /ppdb/daftar
-> POST /ppdb/daftar
-> GET /ppdb/tinjau
-> POST /ppdb/kirim
-> GET /ppdb/berhasil
-> GET /ppdb/lacak
-> POST /ppdb/lacak
```

Draft ownership is stored in the browser session. A draft uses the `draft` applicant status and is only converted to `submitted` after the user reviews the data, accepts the consent statement, and explicitly submits the application.

The registration number format is:

```text
PPDB-{year}-{applicant id padded to 5 digits}
```

The success page displays a private tracking code once. Applicants need only
that single code at `/ppdb/lacak` from another
device. The code is stored only as a SHA-256 hash and is never included in
public URLs.

## Database

Tables added:

- `ppdb_periods`
- `ppdb_applicants`
- `ppdb_documents`
- `ppdb_status_histories`
- `ppdb_consents`

`ppdb_applicants.tracking_token_hash` stores the private tracking credential;
the original code is not persisted.

Drafts are represented by `ppdb_applicants.status = draft`; no separate `ppdb_drafts` table is required.

Stable applicant statuses are represented by `App\Enums\PpdbApplicantStatus`:

```text
draft
submitted
under_review
needs_revision
verified
accepted
rejected
```

Administrative transitions are whitelisted in the enum and recorded in `ppdb_status_histories`.

## Private Documents

Required documents:

- Kartu Keluarga.
- Akta Kelahiran.

Accepted input types are PDF, JPG, JPEG, and PNG, with a maximum size of 2 MB per file. The limit and storage disk are configurable through `config/ppdb.php`.

Files are stored on the private `local` disk by default. Stored paths are never exposed in public URLs. Downloads require an authenticated administrator and return private-cache headers. Replaced and failed files are cleaned up.

## Privacy and Decision Boundaries

- The workflow does not send applicant or document data to AI.
- AI cannot accept or reject an applicant.
- Only administrators can change administrative statuses.
- Consent version, time, IP address, and user agent are recorded at final submission.
- Print views use browser printing; no server-side PDF dependency is introduced.

## Tests

Primary test files:

```text
tests/Feature/Ppdb/PpdbWorkflowTest.php
tests/Feature/Ppdb/PpdbAdminTest.php
tests/Unit/Ppdb/PpdbPeriodTest.php
```

Coverage includes:

- Active and closed periods.
- Server-side validation, file type, and file-size limits.
- Draft creation, resumption, and document replacement cleanup.
- Consent, explicit submission, registration number, and duplicate-submit protection.
- Administrator authentication and period management.
- Applicant filters, authorized private downloads, allowed and rejected status transitions, and status history.
- Applicant and filtered recap print views with `noindex` metadata.
- Cross-device public tracking with generic errors for unknown numbers or invalid codes; personal data and document links are never exposed.

Browser QA covered the public information and registration pages at desktop and 390 x 844 mobile viewports. The pages had no horizontal overflow, all user-editable fields had accessible labels, required-field validation activated correctly, and the browser console had no errors.
