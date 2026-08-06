# Agent Workflow

## Goal

Coding agents should act autonomously inside a narrow, explicit task and remain controlled by scope, roadmap, tests, and reporting.

## How the User Should Assign Work

Do not say:

```text
Bangun seluruh website.
```

Use a bounded task:

```text
Kerjakan Phase 1 bagian konfigurasi public_html dan Docker saja.
Baca AGENTS.md, docs/01-architecture.md, docs/02-development-roadmap.md,
dan docs/09-deployment.md. Jangan mengerjakan autentikasi atau CMS.
Pastikan Apache memakai /var/www/html/public_html, Vite membangun ke
public_html/build, lalu jalankan test dan build. Update checklist roadmap.
```

## Required Task Fields

A strong task includes:

- Roadmap phase.
- Exact feature.
- Files or modules likely involved.
- Explicit exclusions.
- Acceptance criteria.
- Commands to run.
- Whether migrations are allowed.
- Whether new dependencies are allowed.

## Agent Task Template

```text
Task:
[Describe one coherent feature.]

Read:
- AGENTS.md
- docs/[relevant-file].md
- nearest nested AGENTS.md

In scope:
- [item]
- [item]

Out of scope:
- [item]
- [item]

Acceptance criteria:
- [observable result]
- [test result]
- [security or UX condition]

Verification:
- ./vendor/bin/pint --test
- php artisan test [optional filter]
- npm run build [when frontend changes]

Report:
- files changed
- commands run
- test results
- remaining risks
- roadmap updates
```

## Todo Persistence Rules

User interruptions append or adjust active todos.
They must not silently discard unfinished todos.
After interruption, resume unfinished work unless explicitly cancelled.

## Suggested Work Size

One task should usually cover one of:

- One foundation concern.
- One CRUD module.
- One media pipeline.
- One public page group.
- One PPDB step.
- One AI feature slice.
- One focused review and repair.

Avoid combining a database redesign, a new UI, a new AI integration, and deployment work in one task.

## Automatic Behavior Rules

The agent may automatically:

- Inspect related files.
- Add tests for requested behavior.
- Refactor directly related code.
- Update relevant documentation.
- Update roadmap checkboxes after verification.
- Add a small dependency only when explicitly allowed or clearly required and explained.

The agent may not automatically:

- Start another roadmap phase.
- Add roles.
- Add infrastructure.
- Change the visual palette.
- Change the framework.
- Implement future chatbot functionality.
- Add paid services.
- Remove security controls.
- rewrite unrelated modules.

## Recommended First Tasks

1. Phase 1: Laravel and `public_html` foundation.
2. Phase 1: minimal fast Docker.
3. Phase 1: one-admin authentication.
4. Phase 1: design tokens and base layouts.
5. Phase 2: pages or posts CRUD.
