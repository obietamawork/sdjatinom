# Design System

## Direction

The visual identity is:

```text
Warm, modern, premium, educational, clean, friendly, professional.
```

It must not look childish, overly corporate, predominantly green, or predominantly blue.

## Palette

```css
:root {
    --color-primary: #B4533C;
    --color-primary-hover: #9E4935;
    --color-primary-dark: #8F3F2F;

    --color-secondary: #6D3B5E;
    --color-secondary-hover: #5C314F;

    --color-accent: #C7923E;
    --color-accent-soft: #F2E1BF;

    --color-background: #FFF8F2;
    --color-surface: #FFFFFF;
    --color-surface-soft: #F4E7DA;
    --color-border: #EBD8C5;

    --color-text: #2B211F;
    --color-text-muted: #6F625D;

    --color-focus: #6F5A7A;
    --color-info: #6F5A7A;
    --color-success: #697A42;
    --color-warning: #B7791F;
    --color-danger: #B3261E;
}
```

Usage target:

- 70% neutral backgrounds and surfaces.
- 20% terracotta and plum.
- 10% gold, violet, and semantic colors.

Do not use white text on muted gold without checking contrast.

## Typography

Primary family:

```text
Plus Jakarta Sans
```

Fallback:

```css
font-family:
    "Plus Jakarta Sans",
    Inter,
    system-ui,
    -apple-system,
    BlinkMacSystemFont,
    "Segoe UI",
    sans-serif;
```

Weights:

- Body: 400.
- Labels: 500.
- Buttons: 600.
- Headings: 600–700.

Fonts should be bundled locally when licensing permits.

## Layout

- Content max width: 1200px.
- Section spacing desktop: 4.5rem (72px).
- Section spacing tablet: 3.5rem (56px).
- Section spacing mobile: 2.5rem (40px).
- Readable content width: 72ch.

## Components

- Border radius: 14–20 px (cards), 10–14 px (buttons), 24–30 px (hero).
- Shadows: subtle, warm-neutral (`rgba(43,33,31,0.08)` max).
- Prefer clear borders over heavy shadows.
- Avoid glassmorphism.
- Avoid loud gradients — use one dominant gradient subtly.
- Avoid neon colors.
- Use real school activity photos as the main visual energy.
- Keep animation restrained.
- Respect `prefers-reduced-motion`.

## Navbar

- Height: ~72px.
- Brand: school short name or full name, with optional "Kabupaten Wonogiri" sublabel.
- Menu grouped into dropdowns: Profil Sekolah, Informasi, Direktori, Galeri.
- Active state on parent dropdown when child is active.
- Sticky top, subtle bottom shadow.
- Mobile dropdowns collapse as accordion-like list.

## Footer

- Background: surface-soft.
- Three-column grid: School info (name, tagline, address), Menu quick links, Contact & social.
- Only render sections with data: no phone/email rows when empty, no social section when links empty.
- No placeholder text or "akan ditambahkan" messages.
- Social link icons use a subtle square surface, turn terracotta on hover.

## Hero

- Two-column layout: 60% content / 40% visual on desktop.
- Eyebrow "Website Resmi" with graduation cap icon.
- School name, tagline, description, two CTAs.
- Right side: school photo thumbnail (WebP) or abstract CSS composition with geometric shapes and info card.
- No stock images.
- Bottom corners rounded (28px) on desktop, flat on mobile.

## Page Header

- Background: subtle gradient (surface-soft → background).
- Padding vertical: 40px desktop, 24px mobile.
- Title and subtitle close together.
- No viewport-height or large fixed heights.
- Breadcrumb immediately above.

## Quick Links

- Grid: 4 columns × 2 rows on desktop, 3 columns on tablet, 2 columns on mobile.
- Each card: compact, icon in a small square surface, label, optional helper text.
- Hover: translateY(-3px), subtle shadow.
- Icon wrapper: 44×44px rounded square with primary-tinted background.

## Cards

- Radius: 16px.
- Body padding: 1.25rem–1.35rem.
- Border: 1px solid border color.
- Hover: translateY(-3px), shadow.
- Meta section separated from body by a top border.

## Empty State

- Maximum width: 560px (320px for compact).
- Icon: 2.25rem, low opacity.
- Title in text color, description in muted.
- Action link uses ghost button.
- No large viewport height.
- Sections with no data are hidden entirely on homepage.

## Button System

Public button variants:

| Variant | Background | Text | Border | Hover |
|---|---|---|---|---|
| `btn-public-primary` | Terracotta | White | 2px Terracotta | Hover shade + lift |
| `btn-public-secondary` | Plum | White | 2px Plum | Hover shade + lift |
| `btn-public-outline` | Transparent | Terracotta | 2px Terracotta | Fill Terracotta, white text |
| `btn-public-ghost` | Transparent | Text color | None | Subtle bg + primary text |
| `btn-hero-primary` | White | Terracotta | None | Lift + shadow |
| `btn-hero-secondary` | Transparent | White | 2px 50% white | Full white border + bg |

All buttons: border-radius 12px, font-weight 600, icon gap 0.5rem.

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
