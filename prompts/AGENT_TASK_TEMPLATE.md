# Controlled Agent Task Template

Copy and complete this prompt when assigning work in VS Code.

```text
Task:
[One coherent task.]

Roadmap phase:
[Phase number and name.]

Read first:
- AGENTS.md
- docs/[relevant document].md
- nearest nested AGENTS.md

In scope:
- [item]
- [item]

Out of scope:
- [item]
- [item]

Constraints:
- Keep shared-hosting compatibility.
- Do not add roles.
- Do not start another roadmap phase.
- Do not add dependencies unless required and explained.

Acceptance criteria:
- [observable behavior]
- [validation/security condition]
- [test condition]
- [documentation/roadmap condition]

Verification:
- ./vendor/bin/pint --test
- php artisan test
- npm run build when frontend files change

Final report:
- summary
- files changed
- commands run
- tests and build results
- remaining risks
- roadmap checkboxes updated
```
