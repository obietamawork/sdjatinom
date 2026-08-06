# Criticism, Suggestions, and Complaints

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

### Flow B — Chatbot foundation

Implemented only in the final phase.

The foundation:

- Explains the process.
- Offers anonymous or contact choices.
- Links to the standard form.
- Maintains a chat session.
- Uses whitelisted suggested actions.
- Has fallback behavior.

It must not submit a complaint without explicit user confirmation.

## Standard Form Fields

Suggested fields:

```text
- submission_type
- is_anonymous
- name nullable
- contact nullable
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
