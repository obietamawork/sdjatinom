# Design System

## Direction

Concept name: **"Buku Tulis"** (exercise book) — ink, paper, and the red margin
rule that runs down every Indonesian school notebook, reinterpreted as the
site's structural signature.

```text
Warm, modern, premium, educational, clean, friendly, professional.
```

It must not look childish, overly corporate, or use rounded gradient-card
"AI template" hero patterns.

## Palette

```css
:root {
    --color-ink: #1B2440;          /* headings, nav, admin chrome */
    --color-ink-soft: #4B5470;     /* secondary/muted text */
    --color-paper: #F6F3EA;        /* page background */
    --color-paper-raised: #FFFFFF; /* card/surface background */

    --color-margin: #B8362A;       /* signature accent — the margin rule */
    --color-margin-hover: #96271D;
    --color-margin-deep: #7A2018;

    --color-brass: #A9812E;        /* achievements, official marks */
    --color-brass-soft: #F1E6C8;

    --color-rule: #DAD3C2;         /* hairline borders */
    --color-rule-strong: #C9C0AA;  /* stronger borders, frame mounts */
    --color-line-blue: #C9D4E9;    /* faint ruled-notebook texture */
}
```

`--color-primary`, `--color-secondary`, `--color-accent`, `--color-text`,
`--color-text-muted`, `--color-surface`, `--color-background`, `--color-border`
remain as backward-compatible aliases (see `resources/css/app.css`) so
existing inline `var(--color-primary)` references keep working — always
prefer the named tokens above in new work.

Usage target:

- ~75% paper/ink neutrals.
- The margin red is a single, restrained signature accent — not a
  background color, not decoration for its own sake.
- Brass is reserved for achievements/official marks, used sparingly.

## Typography

Self-hosted (bundled via Vite, see `resources/css/fonts.css` and
`resources/fonts/`, licensed SIL OFL 1.1):

- Display (headings, hero): **Fraunces**, weights 600/700, italic 500 for
  eyebrow/editorial labels. Fallback: Georgia, serif.
- Body / UI: **IBM Plex Sans**, weights 400/500/600/700. Fallback: system-ui.
- Data / meta (dates, ticket numbers, mono labels): **IBM Plex Mono**,
  weights 400/500.

```css
--font-display: 'Fraunces', Georgia, 'Times New Roman', serif;
--font-body: 'IBM Plex Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
--font-mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
```

Weights:

- Body: 400.
- Labels/meta: 500, often uppercase + letter-spacing in mono.
- Buttons: 600.
- Headings: 600–700 (h1/h2 default to 700 globally).

## Layout

- Content max width: 1200px.
- Section spacing desktop: 4.5rem (72px).
- Section spacing tablet: 3.5rem (56px).
- Section spacing mobile: 2.5rem (40px).
- Readable content width: 72ch.

## Components

- Radius: sharp/ledger — 2px on controls and cards (`--radius-control`,
  `--radius-card`), not the "rounded-lg everywhere" template look.
- No shadows on cards; use a 1px border, and border-color shifts to the
  margin red on hover instead of elevation.
- The picture-mount frame (hero, feature images, contact map) uses a double
  border — `border` + `outline` with `outline-offset` — evoking a
  certificate/photo mount, filled with a faint ruled-notebook texture
  (`repeating-linear-gradient` at 30px intervals, `--color-line-blue`).
- Avoid glassmorphism, loud gradients, and neon colors.
- Use real school activity photos as the main visual energy; the line-icon
  fallback (large Font Awesome icon in `--color-rule-strong`) is used only
  when no photos exist yet.
- Keep animation restrained; the hero carousel hard-cuts between slides
  (no crossfade) so per-slide text blocks size naturally.
- Respect `prefers-reduced-motion`.

## Navbar

- Height: ~72px.
- Brand: a 3px margin-red rule to the left of the school name acts as the
  mark — no icon tile/logo square.
- Menu grouped into dropdowns: Profil Sekolah, Informasi, Direktori, Galeri.
- Active state: colored text + 2px bottom border in margin red (no pill
  background).
- Sticky top, 1px bottom border (no shadow).
- Mobile dropdowns collapse as accordion-like list.

## Footer

- Background: `--color-ink` (navy), not brown.
- Two areas: school identity (logo, name, tagline, address, contact, social) and
  grouped links mirroring the navbar — Layanan, Informasi, Direktori, Galeri.
- Link groups: 4 columns on desktop, 2 columns below 768px (never one long list).
- Bottom bar: copyright/footer text followed by Pencarian and Kebijakan Privasi,
  left-aligned so the floating chat button never covers a link.
- School name uses the body font so the numeral "1" stays legible.
- Link tap targets at least 24px tall; muted text at least 4.5:1 contrast on navy.
- Only render sections with data: no phone/email rows when empty, no social section when links empty.
- No placeholder text or "akan ditambahkan" messages.
- Social link icons: bordered square, border turns margin red on hover.

## Hero

- Editorial split: text column (left, border-left 3px margin red) / picture-mount
  frame (right) on desktop; stacks on mobile.
- Eyebrow "Website Resmi" with graduation cap icon, pill-outlined in margin red.
- School name (Fraunces 700), tagline, description, two CTAs.
- Right side: photo inside the ruled picture-mount frame, or the muted
  line-icon fallback when no photos exist yet. No stock images.
- Carousel slides are full editorial units (text + photo change together);
  controls are a plain prev/dot/next row below the frame, not overlaid on
  the photo.
- Closes with a 3px margin-red rule (replaces rounded hero corners).

## Page Header

- Background: `--color-surface`, 1px bottom border (no gradient).
- Title block has a 3px margin-red left border, matching the hero/section
  pattern.
- Padding vertical: ~40px desktop, ~20px mobile.
- Breadcrumb immediately above, mono-styled with `/` dividers.

## Quick Links

- Ledger grid: 4 columns on desktop, 3 tablet, 1 mobile — cells share
  hairline borders (`border-top`/`border-left` on the grid, `border-right`/
  `border-bottom` per cell), not separate floating cards.
- Each cell: a small mono uppercase tag (category), Fraunces label, helper
  text. No icon medallion.
- Hover: background tints to `--color-background`, no lift/shadow.

## Cards

- Radius: 0 (sharp).
- Body padding: 1.25rem–1.35rem.
- Border: 1px solid border color; hover shifts border color to margin red
  (no translateY lift, no shadow).
- Meta section separated from body by a top border; meta text uses the
  mono face.

## Empty State

- Maximum width: 620px.
- Icon: square chip in `--color-surface-soft`, margin-red icon.
- Title in Fraunces 700, description in muted ink.
- Action link uses ghost button.
- No large viewport height.
- Sections with no data are hidden entirely on homepage.

## Button System

Public button variants:

| Variant | Background | Text | Border | Hover |
|---|---|---|---|---|
| `btn-public-primary` | Margin red | White | 1.5px margin red | Darker red shade |
| `btn-public-secondary` | Ink navy | White | 1.5px ink navy | Darker navy shade |
| `btn-public-outline` | Transparent | Ink | 1.5px ink | Fill ink, white text |
| `btn-public-ghost` | Transparent | Muted ink | 1px border color | Border + text turn margin red |
| `btn-hero-primary` | Margin red | White | 1.5px margin red | Darker red shade |
| `btn-hero-secondary` | Transparent | Ink | 1.5px ink | Fill ink, white text |

All buttons: border-radius 2px, font-weight 600, icon gap 0.5rem.

## Section Action Link

- Inline link with arrow icon.
- Primary-colored, right arrow on hover expands gap.
- Not a button.

## Icons

Use Font Awesome Free through Vite.

Rules:

- One icon library.
- Important actions include visible text.
- Decorative icons use `aria-hidden="true"`.
- Icon-only buttons require an accessible name.
- Do not use Pro icons without a license.

## UX Foundations

Use these practical principles:

### Nielsen usability heuristics

- Always show system status.
- Use familiar Indonesian school terminology.
- Allow cancel, back, and edit.
- Keep components and wording consistent.
- Prevent errors before submission.
- Show choices instead of requiring memory.
- Support search, filters, and sensible defaults.
- Keep screens focused.
- Explain errors and recovery.
- Provide concise help.

### Stanford web credibility

- Show the official school identity clearly.
- Display address, phone, email, and service hours.
- Display publication and update dates.
- Avoid broken links and spelling errors.
- Make official sources visible.
- Keep the visual quality professional.

### WCAG 2.2 Level AA

- Semantic HTML.
- Correct heading hierarchy.
- Visible keyboard focus.
- Form labels.
- Alt text.
- Sufficient contrast.
- Do not rely on color alone.
- Accessible error messages.
- Touch-friendly controls.
- Keyboard-operable dialogs.
- `lang="id"`.
- No forced autoplay.

## Responsive Rules

Use mobile-first design.

- One-column forms on mobile.
- No horizontal page scrolling.
- Responsive table wrappers.
- Compact admin cards on small screens when tables are unsuitable.
- Chat widgets must not cover submit buttons.
- Hero sections must not consume the full mobile viewport.
- YouTube embeds preserve aspect ratio.
- Images use responsive sources or dimensions when practical.

## Required UI States

Every feature should define:

- Initial.
- Loading.
- Success.
- Error.
- Empty.
- Disabled.
- Confirmation.
- Partial-data.
- AI-unavailable when relevant.

Never show an empty table without explanatory text.

## Thesis Evaluation

Recommended evaluation:

1. Heuristic evaluation.
2. Task-based usability testing.
3. System Usability Scale.

Suggested user groups:

- Admin.
- Parents or guardians.
- General visitors.

Suggested metrics:

- Task completion.
- Time on task.
- Error count.
- Assistance required.
- SUS score.
- User comments.
