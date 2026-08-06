# Public Content Pages

> **Status:** Phase 4A — Complete (Phase 4B adds Teachers, Facilities, Achievements, Downloads, Contact)
> Covers: news, announcements, and agendas public presentation.

## News

### Public Index

Route: `GET /berita` → `posts.index`
Controller: `PublicPostController@index`
View: `resources/views/posts/index.blade.php`

Features:
- Page header with breadcrumb.
- Published posts from active categories only.
- Pagination (12 per page).
- Category filter via `/berita/kategori/{slug}`.
- Empty state when no posts exist.
- Uses `x-public.content-card` component.
- Card grid: 3 columns desktop, 2 columns tablet, 1 column mobile.

### Public Detail

Route: `GET /berita/{post:slug}` → `posts.show`
Controller: `PublicPostController@show`
View: `resources/views/posts/show.blade.php`

Features:
- 404 for draft, future, or inactive-category posts.
- Uses editorial `detail-article` layout (max-width ~800px centered).
- Title, metadata bar with category link, date, author.
- Excerpt in a styled callout box with left accent border.
- Content with safe rendering.
- Related posts section (3 max, same category, excluding current).
- Breadcrumb and back link (ghost style, not Bootstrap outline button).
- SEO metadata (title, description, canonical, OG).

### Related Posts

```php
Post::with(['category', 'author'])
    ->where('id', '!=', $post->id)
    ->where('category_id', $post->category_id)
    ->whereHas('category', fn($q) => $q->active())
    ->published()
    ->latestPublished()
    ->take(3)
    ->get();
```

## Announcements

### Public Index

Route: `GET /pengumuman` → `announcements.index`
Controller: `PublicAnnouncementController@index`
View: `resources/views/announcements/index.blade.php`

Features:
- Currently visible announcements only.
- Pinned first, then by start date.
- Period information.
- Pinned badge (muted gold, not red).
- Pagination (12 per page).
- Empty state with supplementary text in slot.
- Card grid: 3 columns desktop, 2 columns tablet, 1 column mobile.

### Public Detail

Route: `GET /pengumuman/{announcement:slug}` → `announcements.show`
Controller: `PublicAnnouncementController@show`
View: `resources/views/announcements/show.blade.php`

Features:
- 404 for draft, scheduled, expired, or future-published.
- Uses editorial `detail-article` layout.
- Title, metadata bar with date, author, period.
- Pinned indicator.
- Summary in callout box.
- Content with safe rendering.
- Breadcrumb and back link (ghost style).
- SEO metadata.

## Agendas

### Public Index

Route: `GET /agenda?status=upcoming|past` → `agendas.index`
Controller: `PublicAgendaController@index`
View: `resources/views/agendas/index.blade.php`

Features:
- Two custom-style tabs ("Akan Datang" default, "Arsip") using `agenda-tabs` class.
- Upcoming: ongoing first, then upcoming, nearest start time.
- Archive: past agendas, newest first.
- Pagination (12 per page).
- Time status badges (upcoming/ongoing/past).
- Location display.
- Empty states for each tab.
- Card grid: 3 columns desktop, 2 columns tablet, 1 column mobile.
- Query string preserved during pagination.

### Public Detail

Route: `GET /agenda/{agenda:slug}` → `agendas.show`
Controller: `PublicAgendaController@show`
View: `resources/views/agendas/show.blade.php`

Features:
- 404 for draft or future-published.
- Past published agendas remain accessible.
- Uses editorial `detail-article` layout.
- Title, time status badge, date range with WIB, location.
- Summary in callout box, description with safe rendering.
- Breadcrumb and back link (ghost style).
- SEO metadata.

## Query Behavior

All public queries:
- Only show published content (`status = published`, `published_at <= now()`).
- Hide drafts, future publications, and inactive categories.
- Use Eloquent scopes for clarity.
- Eager load relations (category, author).
- Paginate (12 per page).
- No N+1 queries.

## Security

- All content rendered with `{!! nl2br(e(...)) !!}`.
- No raw HTML or raw iframes.
- No hidden admin endpoints.
- No internal storage paths exposed.
- Canonical pages use protected slugs.