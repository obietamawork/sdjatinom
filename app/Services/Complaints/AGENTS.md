# Complaint Service Rules

These rules apply inside `app/Services/Complaints/`.

- Read `docs/06-complaints.md`.
- Support anonymous and identified submissions.
- Preserve the original report.
- Generate a ticket number through backend logic.
- Use transactions for ticket and initial history.
- Store sensitive attachments privately.
- Only admin changes status.
- Store follow-up history.
- AI analysis is separate and advisory.
- Label AI output as requiring human verification.
- AI must not declare guilt, decide sanctions, close tickets, or contact outside parties.
- Chatbot work is foundation-only until the final roadmap phase.
