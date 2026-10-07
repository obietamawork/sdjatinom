# PPDB

## Implementation Status

The standard PPDB flow in Phase 5 and the chatbot foundation in Phase 9 are complete.

Implementation details and verification results are documented in `docs/33-standard-ppdb.md` and `docs/35-phase9-chatbot-foundations.md`.

## Two Flows

### Flow A — Standard form

This is the primary and complete implementation.

```text
Information page
-> Registration form
-> Backend validation
-> Private document upload
-> Review
-> Consent
-> Explicit submission
-> Registration number
```

### Flow B — Chatbot foundation

This foundation is implemented in the final roadmap phase.

The initial chatbot:

- Answers PPDB FAQs.
- Explains requirements.
- Explains the process.
- Shows suggested actions.
- Links to the standard form.
- Has conversation state and fallback.

The global school chatbot provides a PPDB conversation mode. It collects the
validated personal fields one at a time in the server session, requires an
explicit confirmation before creating a private draft, uploads the two required
documents directly to private storage, presents the consent statement, and uses
the existing transactional submit action only after explicit final consent.
Documents never enter the AI provider request.

## Standard Features

- PPDB periods.
- Open and closed status.
- Requirement information.
- Applicant form.
- Draft support only if approved.
- Private documents.
- Review page.
- Consent.
- Final submit button.
- Registration number.
- Admin list and detail.
- Status and status history.
- Browser print views.
- Optional Resend email confirmation when a valid guardian email is provided.
- Resend status-update email after an admin changes the application status.

Submission email contains only the registration number, one-time visible tracking
code, and tracking link. Status email contains only the registration number,
status label, and tracking link. Student identity, NIK, address, and uploaded
documents are never included in email.

## Statuses

Use a PHP backed enum:

```text
draft
submitted
under_review
needs_revision
verified
accepted
rejected
```

Only the admin changes administrative status.

AI never accepts or rejects applicants.

## Form UX

- Mobile friendly.
- Clear section headings.
- Progress indicator when multi-step.
- Field-level guidance.
- Preserve user input after validation errors.
- Review before submit.
- Consent checkbox.
- Explicit `Kirim Pendaftaran` button.
- Prevent double submission.

## Private Documents

Store outside `public_html`.

Validation includes:

- Allowed MIME.
- File extension.
- Maximum size.
- Random filename.
- Path safety.
- Authorized download route.
- Cleanup.

Documents are never sent to the LLM.

AI may receive only completion status such as:

```json
{
  "kartu_keluarga": "uploaded",
  "akta_kelahiran": "missing"
}
```

## Consent

Store:

```text
- ppdb_applicant_id
- consent_version
- consented_at
- ip_address
- user_agent
```

The consent text explains purpose, data categories, storage, relevant AI use, contact, and correction procedures.

## Browser Print

Do not generate PDFs on the server.

Routes:

```text
admin.ppdb.applicants.print
admin.ppdb.recap.print
```

Views:

```text
resources/views/admin/ppdb/print/layout.blade.php
resources/views/admin/ppdb/print/applicant.blade.php
resources/views/admin/ppdb/print/recap.blade.php
```

Use A4 print CSS and a visible button:

```html
<button type="button" class="no-print" onclick="window.print()">
    <i class="fa-solid fa-print" aria-hidden="true"></i>
    Cetak / Simpan sebagai PDF
</button>
```

Do not automatically call `window.print()`.

Print routes:

- Require authentication.
- Do not expose sensitive data in query strings.
- Validate filters.
- Exclude public navigation, sidebar, and chatbot.
- Use `noindex`.

## Chatbot Foundation States

```text
welcome
information
ready_to_register
redirect_to_form
completed
cancelled
```

Suggested actions:

```text
Lihat Persyaratan
Lihat Jadwal
Cara Mendaftar
Buka Formulir PPDB
Cek Kelengkapan Dokumen
Hubungi Sekolah
```

All model-suggested actions are mapped through a backend whitelist.

## Conversational Submission Safety

The completed conversational entry follows these rules:

- Backend owns the state.
- Backend selects the field.
- Backend validates values.
- AI only proposes structured values.
- Users confirm values.
- Final submission uses a normal backend action.
- No SQL or dynamic database column names come from the model.

The implementation does not call the LLM for
identity-field parsing, masks sensitive values in the review response, validates
each uploaded document and stores it outside `public_html`, and does not create
a submitted application or consent record until the explicit chat submission
action invokes the normal backend submit workflow.
