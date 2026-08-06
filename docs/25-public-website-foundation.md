# Public Website Foundation

> **Status:** Phase 4A — Complete (Phase 4B extends this with Teachers, Facilities, Achievements, Downloads, Contact)
> Covers: public layout, reusable components, homepage sections, CSS modules, SEO metadata, date/time formatting, safe rendering.

## Public Layout

File: `resources/views/layouts/public.blade.php`

The layout provides:

- **Skip link** — visible on keyboard focus, links to `#main-content`.
- **Navbar** — `components.public.navbar` with school name, page links, and profile dropdown.
- **Flash messages** — `components.ui.flash-message`.
- **Main landmark** — `<main id="main-content">`.
- **Footer** — `components.public.footer` with address, contact, social links, and copyright.
- **Meta tags** — `title`, `meta_description`, `canonical`, Open Graph (`og:title`, `og:description`, `og:type`, `og:url`).
- **No fake images** — Open Graph image is intentionally not set.

All view data is escaped using Blade's `{{ }}` or the `e()` helper.

### Site Settings Integration

| Layout Element | Site Setting Key | Fallback |
|---|---|---|
| Navbar brand | `school_short_name` → `school_name` | `app.name` ("SD Negeri 1 Jatinom") |
| Navbar sublabel | always "Kabupaten Wonogiri" when both names are set | — |
| Meta description | `meta_description` | — |
| Footer school name | `school_name` | `app.name` |
| Footer tagline | `tagline` | — |
| Footer address | `address` | — |
| Footer phone | `phone` | hidden if empty |
| Footer email | `email` | hidden if empty |
| Footer office hours | `office_hours` | hidden if empty |
| Footer social links | `facebook_url`, `instagram_url`, `youtube_url` | section hidden if all empty |
| Footer text | `footer_text` | dynamic copyright fallback |

**Footer rule**: never show `Telepon: —`, `Email: —`, or "(tautan media sosial akan ditambahkan)". If a field is empty, hide its entire row or section.

## Navbar Menu Grouping

| Group | Items |
|---|---|
| Profil Sekolah (dropdown) | Profil Sekolah, Sejarah Sekolah, Visi dan Misi, Struktur Organisasi |
| Informasi (dropdown) | Berita, Pengumuman, Agenda |
| Direktori (dropdown) | Guru dan Staf, Fasilitas, Prestasi, Unduhan |
| Galeri (dropdown) | Galeri Foto, Galeri Video |

Always grouped even when some profile pages are unpublished. Active state applies to the parent dropdown when any child route is active.

## Reusable Public Components

Located in `resources/views/components/public/`:

| Component | Purpose |
|---|---|
| `page-header` | Section header with title, subtitle, and optional icon (compact variant available) |
| `breadcrumb` | Accessible breadcrumb nav with `aria-label="Breadcrumb"` |
| `empty-state` | Empty state with icon, message, optional slot text, and back link (compact variant available) |
| `section-heading` | Section heading with title, subtitle, and action link (uses `section-action-link` class) |
| `content-card` | Reusable content card with title, excerpt, date, category (uses `category-badge`), author |
| `date-badge` | Date display with icon |
| `status-badge` | Colored status badge (pinned, upcoming, ongoing, past, featured) |
| `pagination` | Wrapper around Bootstrap 5 pagination with accessible nav |

Design rules:
- No queries in Blade components.
- All user-generated content is escaped.
- Empty states never use stock images.
- External links use `rel="noopener noreferrer"`.
- Homepage sections with no data are **hidden entirely** (no empty state on homepage).

## Public CSS

Files:
- `resources/css/public.css` — all public design system styles (Phase 4A.5 redesign).

Structure:
- Design tokens & global resets (content max width, spacing, radius variables).
- Typography & headings (`public-heading`, `public-body`).
- Navbar (`.public-navbar`).
- Hero section (`.hero-section`, two-column layout).
- Section spacing (`.section-spacing` with responsive breakpoints).
- Section heading (`.section-heading-wrapper`).
- Cards (`.public-card`, `.public-card__body`, `.public-card__meta`).
- Breadcrumb (`.public-breadcrumb`).
- Page header (`.page-header`, `.page-header--sm`).
- Empty state (`.empty-state`, `.empty-state--compact`).
- Badges (`.badge-status` variants).
- Date badge (`.date-badge`).
- Pagination (`.public-pagination`).
- Quick links (`.quick-links` 4-column grid, `.quick-link__icon-wrapper`).
- Highlights (`.highlight-item`).
- Video placeholder (`.video-placeholder`).
- Button system (`.btn-public-primary`, `.btn-public-secondary`, `.btn-public-outline`, `.btn-public-ghost`, `.btn-hero-primary`, `.btn-hero-secondary`, `.section-action-link`, `.content-back-link`).
- Detail article layout (`.detail-article`, `.detail-article__header`, `.detail-article__meta`, `.detail-article__excerpt`, `.detail-article__body`, `.detail-article__footer`).
- Closing CTA (`.closing-cta`).
- Footer (`.site-footer`, `.footer-quick-links`, `.footer-social-links`, `.footer-bottom`).
- Agenda tabs (`.agenda-tabs`).
- Category badge (`.category-badge`).
- Content category label (`.content-category-label`).
- Related posts section (`.related-section`).
- Responsive breakpoints.
- Reduced motion support (`prefers-reduced-motion`).

## Homepage Sections

File: `resources/views/welcome.blade.php`
Controller: `app/Http/Controllers/HomeController.php`
Service: `app/Services/PublicWebsite/HomepageService.php`

### Data Loading

All data is loaded in `HomepageService::getData()`:

| Section | Query | Limit |
|---|---|---|
| Hero | Site Settings (existing cache) | 1 |
| Quick links | Static routes | — |
| Latest news | Published posts, active categories | 4 |
| Active announcements | Currently visible, pinned first | 3 |
| Upcoming agenda | Upcoming + ongoing, nearest first | 3 |
| Featured achievements | Published, featured, public | 3 |
| Featured facilities | Active, public, ordered | 3 |
| Photo gallery | Published albums with photo count | 3 |
| Video gallery | Published videos | 3 |

No queries in Blade templates. All data is eager-loaded.

## School Profile Pages

Using the existing Pages CMS with slugs:
- `profil-sekolah` — School profile
- `sejarah-sekolah` — History
- `visi-misi` — Vision and mission
- `struktur-organisasi` — Organizational structure

These slugs are protected and cannot be used for other pages.

Route behavior: `/halaman/{page:slug}` (existing pattern).

The navbar groups these pages under a "Profil Sekolah" dropdown when they are published and `show_in_navigation = true`.

## News and Articles

Public routes: `/berita`, `/berita/{slug}`, `/berita/kategori/{category:slug}`

Features:
- Published posts only (draft/future hidden).
- Active categories only.
- Category filter.
- Pagination (12 per page).
- Featured posts section.
- Related posts (3 max, same category, not current).
- Safe rendering: `{!! nl2br(e($post->content)) !!}`.
- SEO metadata: title, meta description, canonical URL, Open Graph.

## Announcements

Public routes: `/pengumuman`, `/pengumuman/{slug}`

Features:
- Currently visible announcements only (`published`, `published_at <= now()`, within `starts_at`/`ends_at`).
- Pinned first.
- Period display.
- Urgency hierarchy: pinned uses muted gold, not red.
- No blinking, no autoplay, no modal.
- Safe rendering: `{!! nl2br(e($announcement->content)) !!}`.
- SEO metadata.

## Agendas

Public routes: `/agenda?status=upcoming|past`, `/agenda/{slug}`

Features:
- Tab navigation: "Akan Datang" (default) and "Arsip".
- Upcoming tab: ongoing first, then upcoming, nearest first.
- Archive tab: past agendas, newest first.
- WIB timezone displayed clearly.
- Safe rendering: `{!! nl2br(e($agenda->description)) !!}`.
- SEO metadata.

## SEO Metadata

All content detail pages provide:

```blade
@section('title', '...')
@section('meta_description', '...')
@section('canonical', route('...'))
@section('og_title', '...')
@section('og_description', '...')
@section('og_type', 'article')
@section('og_url', route('...'))
```

No fake Open Graph images.

## Date/Time Formatting

- Locale: Bahasa Indonesia (via Laravel `isoFormat`).
- Timezone: `Asia/Jakarta` (WIB).
- Format: `D MMM YYYY` for dates, `D MMM YYYY, HH:mm` for times.
- WIB appended to agenda times.
- Null dates handled safely.

## Safe Rendering

All user-generated text content uses:
```blade
{!! nl2br(e($content)) !!}
```

This escapes all HTML first, then converts newlines to `<br>` tags. No raw HTML is rendered. No raw iframes are allowed.

## Performance

- No queries in Blade templates.
- No N+1 queries (eager loading where needed).
- Homepage queries limited to 3-6 records each.
- Navigation pages cached by existing View Composer (single query per request).
- Site Settings cached with 24-hour TTL.
- Gallery thumbnails used for previews.
- Click-to-load for YouTube (no iframe before user action).

## Phase 4B (Not Yet Implemented)

- Teachers public redesign.
- Facilities public redesign.
- Achievements public redesign.
- Downloads public redesign.
- Contact page.
- Final responsive review.
- Final accessibility review.