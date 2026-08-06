# Database Guide

This is a suggested model, not permission to create every table immediately.

Create tables only when their roadmap phase begins.

## Authentication

```text
users
password_reset_tokens
sessions
login_attempts
```

Do not create role or permission tables.

## CMS

```text
pages
posts
post_categories
announcements
agendas
teachers
facilities
achievements
downloads
site_settings
```

## Media

```text
gallery_albums
gallery_images
gallery_videos
```

## PPDB

```text
ppdb_periods
ppdb_applicants
ppdb_drafts
ppdb_documents
ppdb_status_histories
ppdb_consents
```

Final chatbot phase only:

```text
ppdb_conversations
ppdb_conversation_messages
```

## Complaints

```text
complaint_tickets
complaint_status_histories
complaint_follow_ups
```

Final chatbot or analysis phase only:

```text
complaint_conversations
complaint_conversation_messages
complaint_ai_analyses
```

## AI

```text
ai_usage_logs          # Phase 7 — created
```

Future tables (Phase 8+):

```text
ai_content_suggestions
ai_search_logs
ai_prompt_templates
school_chat_conversations
school_chat_messages
ppdb_conversations
ppdb_conversation_messages
complaint_conversations
complaint_conversation_messages
complaint_ai_analyses
```

## Migration Rules

- Migrations must be reversible.
- Add indexes for filters, slugs, statuses, dates, and foreign keys.
- Use unique constraints for real uniqueness.
- Use foreign-key actions intentionally.
- Avoid database enum columns when PHP enums and portable strings are more practical.
- Use timestamps.
- Use soft deletes only where recovery is valuable.
- Avoid JSON columns for ordinary relational data.
- Avoid storing full prompts containing sensitive data.
- Keep private file metadata separate from public URLs.

## Transactions

Use transactions for:

- Final PPDB submission and status history.
- Complaint ticket plus status history.
- Multi-record content creation.
- Operations where partial database state is unacceptable.

Remember: filesystem changes need explicit cleanup even when database transactions roll back.
