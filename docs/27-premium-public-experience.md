# Premium Public Experience — Design Specification

> Phase 4A.6 — Acceptance Contract

## Design Direction

Premium Institutional Editorial: berwibawa, hangat, berbasis konten dan fotografi sekolah,
tipografi kuat, whitespace terukur, warna sebagai aksen.

## Grid System

- Wide content: 1240px (navbar, hero, sections, footer)
- Standard content: 1120px (internal list pages)
- Editorial article: 760–820px (detail pages)
- Text measure: ~70 karakter
- Page horizontal padding: 32px desktop, 20px mobile

## Container Classes

```css
.container--wide { max-width: 1240px; }
.container--standard { max-width: 1120px; }
.container--narrow { max-width: 800px; }
```

## Spacing (8px scale)

- Section desktop: 80px
- Section tablet: 64px
- Section mobile: 48px
- Card padding: 24–32px
- Page header vertical: 48–64px

## Typography

- Family: Plus Jakarta Sans
- Hero display: `clamp(2.75rem, 5vw, 4.75rem)` weight 700
- Page h1: `clamp(2.1rem, 3.8vw, 3.25rem)` weight 700
- Section h2: `clamp(1.65rem, 2.5vw, 2.35rem)` weight 700
- Card h3: 1.1–1.35rem weight 600
- Body: 1rem–1.075rem line-height 1.65–1.8
- Small/metadata: 0.82–0.9rem
- Color: Charcoal (#2B211F) for headings and body

## Color Usage

| Role | Color | Hex |
|---|---|---|
| Primary actions & brand | Terracotta | #B4533C |
| Secondary accent | Plum | #6D3B5E |
| Highlight | Muted Gold | #C7923E |
| Body background | Warm Cream variant | #FFFCFA |
| Section alt background | Warm Cream | #FFF8F2 |
| Card surface | White | #FFFFFF |
| Text | Charcoal | #2B211F |
| Muted text | Dusty Violet | #6F5A7A |

Rhythm: Body #FFFCFA → Soft section #FFF8F2 → Feature section white → CTA Plum/Terracotta → Footer neutral warm.

## Radius

- Small controls: 10px
- Buttons: 12px
- Cards: 18px
- Feature/hero: 28–32px

## Shadows

- Level 1: `0 2px 8px rgba(43,33,31,0.06)` (cards, dropdowns)
- Level 2: `0 8px 24px rgba(43,33,31,0.1)` (hover, featured)
- No shadow on sections or backgrounds

## Button Hierarchy

1. **Primary** (`btn-premium-primary`): Terracotta fill, white text, 12px radius
2. **Secondary** (`btn-premium-secondary`): Plum fill, white text
3. **Outline** (`btn-premium-outline`): Transparent, Terracotta border/text, hover fill
4. **Ghost** (`btn-premium-ghost`): Transparent, muted text, hover Terracotta
5. **Hero CTA** (`btn-hero-primary`): White fill, Terracotta text
6. **Hero ghost** (`btn-hero-secondary`): Transparent, white border/text

## Image Ratios

| Context | Ratio | Max Dims | Quality |
|---|---|---|---|
| Hero desktop | 16:9 | 1600×900 | 82 |
| Hero tablet | 8:5 | 1200×750 | 82 |
| Hero mobile | 4:5 | 768×960 | 80 |
| Editorial feature | 3:2 | 1200×800 | 82 |
| Content card | 3:2 | 800×533 | 82 |
| Thumbnail | 3:2 | 480×320 | 78 |
| Open Graph | 1.91:1 | 1200×630 | 82 |
| Gallery main | free | 2000×2000 | 82 |

## Carousel Behavior

- Source: published gallery photos with valid alt text and hero variant
- Max 5 slides
- Autoplay 6.5s, pause on hover/focus
- Pause/play, prev/next, indicators
- Reduced motion disables autoplay
- Tab hidden pauses autoplay

## Empty States

- Max width: 600px
- Padding: 32–40px
- Icon: 40–48px
- White card or subtle border
- One empty state per page

## Filter Forms

- White surface, warm border, 18px radius
- Compact, responsive grid
- Terracotta apply, ghost reset
- No Bootstrap blue

## Mobile Behavior

- Navbar: hamburger with accessible label
- Hero: single column, reduced height
- Quick actions: 2 columns
- Cards: 1 column
- Footer: stacked

## Implementation Status

- [x] Encoding & icon recovery — No mojibake found, Font Awesome via icon classes
- [x] Design tokens — CSS custom properties in `public.css`
- [x] Container system — `.container--wide`, `.container--standard`, `.container--narrow`
- [x] Typography — Plus Jakarta Sans via existing CSS
- [x] Color composition — Surface rhythm implemented in CSS
- [x] Radius & elevation — CSS variables, two shadow levels
- [x] Button hierarchy — 6 button classes defined in CSS
- [x] Media variant profiles — `config/media.php` variants section
- [x] Variant generation service — `ImageOptimizationService::generateVariants()`
- [x] Variant lifecycle — Store, update, destroy in `GalleryPhotoController`
- [x] Regeneration command — `media:regenerate-gallery-variants`
- [x] Responsive image component — `components/public/responsive-image.blade.php`
- [x] Premium homepage — Hero carousel, quick actions, asymmetric news, info panels, gallery strip, CTA
- [x] Hero carousel — Auto-play 6.5s, pause/play, prev/next, indicators, keyboard, reduced motion
- [x] Canonical pages — `school:ensure-core-pages` command
- [x] Conditional links — Navbar/profile hidden when pages absent
- [x] Empty states — Compact, consistent, max-width 600px
- [x] Filter system — Shared `filter-panel` component, premium style
- [x] Footer — Adaptive columns, no placeholder data
- [x] Demo visual fixture — `demo:seed-public-visuals` / `demo:clear-public-visuals`
- [x] FacilityTest — All tests passing
- [x] Full regression — 714 tests passed
- [x] Pint — 7 issues fixed, all clean
- [x] Frontend build — Vite build successful
- [x] Encoding scan — No malformed characters
- [x] Screenshots — Desktop (1440×900), Tablet (768×1024), Mobile (390×844) captured