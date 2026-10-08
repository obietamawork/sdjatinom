# Standard Complaints Implementation

## Status

Phase 6 is complete.

Implemented:

- Public information and standard submission pages.
- Anonymous or identified submission choice.
- Optional reporter contact details.
- Criticism, suggestion, and complaint types.
- Controlled report categories.
- Private optional attachments.
- Deterministic ticket-number generation.
- Public status tracking with one private tracking code (format `ADU-XXXX-XXXX-XXXX-XXXX`, case/space/hyphen insensitive) shown once on the success page.
- Admin list, filters, and detail page.
- Whitelisted status transitions and status history.
- Separate follow-up notes that do not modify the original report.

The complaint chatbot and AI analysis are not part of this phase and remain scoped to Phase 9.

## Public Workflow

```text
GET /pengaduan
-> GET /pengaduan/kirim
-> POST /pengaduan/kirim
-> GET /pengaduan/berhasil
-> GET /pengaduan/lacak
-> POST /pengaduan/lacak
```

The form supports anonymous submissions. When anonymity is selected, any supplied name or contact is explicitly discarded by backend logic. For an identified report, the reporter name is required while contact remains optional.

The ticket-number format is:

```text
ADU-{year}-{ticket id padded to 6 digits}
```

The success page displays a private tracking code once. Reporters need only that
single code at `/pengaduan/lacak` from another
device. The code is stored only as a SHA-256 hash and is never included in
public URLs.

## Database

Tables added:

- `complaint_tickets`
- `complaint_status_histories`
- `complaint_follow_ups`

`complaint_tickets.tracking_token_hash` stores the private tracking credential;
the original code is not persisted.

Stable statuses are represented by `App\Enums\ComplaintStatus`:

```text
new
verified
in_progress
resolved
rejected
```

Administrative transitions are whitelisted by the enum and executed inside a locked database transaction. Every accepted transition records its previous status, new status, optional note, administrator, and time.

## Original Report Integrity

The application does not expose an update or delete endpoint for the original public report. Administrative status changes and follow-up notes are stored in separate tables.

The original chronology is escaped before display. AI is not invoked and cannot edit the report, declare guilt, determine sanctions, contact outside parties, or close a ticket.

## Private Attachments

Attachments are optional. Accepted formats are PDF, JPG, JPEG, and PNG, with a maximum size of 2 MB. The storage disk and limits are configured through `config/complaints.php`.

Files are stored on the private `local` disk by default. Stored paths are never exposed as public URLs. Downloads require an authenticated administrator and return private, no-store, and nosniff response headers.

## Tests

Primary test files:

```text
tests/Feature/Complaints/ComplaintWorkflowTest.php
tests/Feature/Complaints/ComplaintAdminTest.php
tests/Unit/Complaints/ComplaintStatusTest.php
```

Coverage includes:

- Public information and form availability.
- Server-side validation and acknowledgement.
- Anonymous identity removal and identified-name validation.
- Ticket number and initial history creation.
- Private attachment storage, type validation, and size validation.
- Session-limited success page.
- Administrator authorization, filters, detail, and private downloads.
- Allowed and rejected status transitions.
- Follow-up validation and preservation of the original chronology.
- Escaping of untrusted report content.
- Cross-device public tracking with generic errors for unknown tickets or invalid codes; report text, identity, attachments, and follow-up notes are never exposed.

Browser QA covered public and admin pages at desktop and 390 x 844 mobile viewports. The pages had no horizontal overflow, all user-editable fields had accessible labels, native required-field validation activated correctly, responsive tables were present, and the browser console had no errors.
