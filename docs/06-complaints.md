# Criticism, Suggestions, and Complaints

## Implementation Status

The standard criticism, suggestion, and complaint flow in Phase 6, its chatbot foundation, and the guided backend chat submission are complete. Optional AI analysis remains future work.

Implementation details and verification results are documented in `docs/34-standard-complaints.md` and `docs/35-phase9-chatbot-foundations.md`.

## Two Flows

### Flow A — Standard form

Complete this first.

```text
Information page
-> Anonymous or identified choice
-> Category and chronology
-> Backend validation
-> Ticket creation
-> Ticket number
-> Admin review and follow-up
```

### Flow B — Chatbot foundation and guided submission

Implemented in the final roadmap phase.

The information foundation:

- Explains the process.
- Offers anonymous or contact choices.
- Can switch safely to the deterministic complaint-submission tool.
- Maintains a chat session.
- Uses whitelisted suggested actions.
- Has fallback behavior.

It must not submit a complaint without explicit user confirmation.

The Pengaduan mode in the global chatbot calls a guided submission endpoint that
collects one validated field at a time, keeps the working data only in the server
session, and does not call an AI model.
It supports anonymous and identified reports. A ticket, tracking token, and initial
status history are created only after the user reviews the summary and selects
`Konfirmasi dan Kirim`. Attachments remain available only through the standard form.

## Standard Form Fields

Suggested fields:

```text
- submission_type
- is_anonymous
- name nullable
- contact nullable, email only
- category
- title
- chronology
- attachment nullable
- consent or acknowledgement when needed
```

## Ticket Statuses

Use a PHP backed enum:

```text
new
verified
in_progress
resolved
rejected
```

Only the admin changes statuses.

Store status history and follow-up notes.

For identified reports, a valid optional email address can receive the ticket
number, one-time visible tracking code, and later status updates through Resend.
Anonymous reports discard both name and email. Notification emails never include
the report title, chronology, identity, or attachment.

## Original Report Integrity

The original report is immutable except for controlled corrections with audit history.

AI analysis, summaries, and recommendations are stored separately.

AI must not:

- Change the original chronology.
- Add accusations.
- Declare guilt.
- Decide sanctions.
- Promise resolution.
- Close the ticket.
- Contact outside parties automatically.

## Optional AI Analysis

Structured output may include:

```json
{
  "summary": "Ringkasan laporan",
  "category": "fasilitas",
  "urgency": "medium",
  "risk_indicators": ["kebersihan"],
  "mitigation_suggestions": ["Melakukan pemeriksaan fasilitas"],
  "requires_human_review": true
}
```

Display:

```text
Analisis awal oleh AI. Hasil harus diverifikasi oleh admin.
```

## Attachments

Sensitive attachments remain private.

Use authorized controller downloads.

Do not expose storage URLs directly.

## Chatbot Foundation States

```text
welcome
choose_anonymous
explain_process
redirect_to_form
completed
cancelled
```

Suggested actions:

```text
Kirim Secara Anonim
Cantumkan Kontak
Buka Form Pengaduan
Lihat Cara Kerja
Batalkan
```

The guided submission uses its own `welcome`, `collecting`, `review`, `handoff`,
and `cancelled` states. The `handoff` state here means the confirmed backend
transaction has produced a ticket and private tracking destination; it is not a
menu link to the standard form. Explanatory AI conversation cannot submit a report.
